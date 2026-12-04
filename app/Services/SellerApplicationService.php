<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Exceptions\DomainRuleException;
use App\Models\SellerProfile;
use App\Models\User;
use App\Notifications\SellerApplicationReviewedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pengajuan & verifikasi penjual (PRD §5.2). Dokumen disimpan di disk `local` (private).
 */
class SellerApplicationService
{
    public function __construct(private AuditLogger $audit) {}

    public function submit(User $user, array $data, UploadedFile $selfie, ?UploadedFile $idDocument = null): SellerProfile
    {
        $profile = $user->sellerProfile;

        if ($profile && $profile->verification_status !== VerificationStatus::Rejected) {
            throw new DomainRuleException($profile->verification_status === VerificationStatus::Approved
                ? 'Kamu sudah menjadi penjual terverifikasi.'
                : 'Pengajuanmu sedang ditinjau admin. Tunggu hasilnya dulu, ya.');
        }

        $dir = "seller-applications/{$user->id}";
        $oldPaths = $profile ? array_filter([$profile->selfie_path, $profile->id_document_path]) : [];

        return DB::transaction(function () use ($user, $profile, $data, $selfie, $idDocument, $dir, $oldPaths) {
            $profile ??= new SellerProfile(['user_id' => $user->id]);
            $profile->user_id = $user->id;
            $profile->fill($data);
            $profile->forceFill([
                'verification_status' => VerificationStatus::Pending,
                'rejection_reason' => null,
                'submitted_at' => now(),
                'verified_at' => null,
                'verified_by' => null,
                'selfie_path' => $selfie->store($dir, 'local'),
                'id_document_path' => $idDocument?->store($dir, 'local'),
            ])->save();

            Storage::disk('local')->delete($oldPaths);

            return $profile;
        });
    }

    public function approve(SellerProfile $profile, User $admin): void
    {
        $this->ensurePending($profile);

        DB::transaction(function () use ($profile, $admin) {
            $profile->forceFill([
                'verification_status' => VerificationStatus::Approved,
                'rejection_reason' => null,
                'verified_at' => now(),
                'verified_by' => $admin->id,
            ])->save();

            $user = $profile->user;
            if ($user->role === UserRole::Buyer) {
                $user->forceFill(['role' => UserRole::Seller])->save();
            }

            $this->audit->log('seller.approved', $profile, ['verification_status' => 'pending'], [
                'verification_status' => 'approved',
                'shop_name' => $profile->shop_name,
            ], $admin);
        });

        $profile->user->notify(new SellerApplicationReviewedNotification(true));
    }

    public function reject(SellerProfile $profile, User $admin, string $reason): void
    {
        $this->ensurePending($profile);

        $profile->forceFill([
            'verification_status' => VerificationStatus::Rejected,
            'rejection_reason' => $reason,
        ])->save();

        $this->audit->log('seller.rejected', $profile, ['verification_status' => 'pending'], [
            'verification_status' => 'rejected',
            'reason' => $reason,
        ], $admin);

        $profile->user->notify(new SellerApplicationReviewedNotification(false, $reason));
    }

    private function ensurePending(SellerProfile $profile): void
    {
        if ($profile->verification_status !== VerificationStatus::Pending) {
            throw new DomainRuleException('Pengajuan ini sudah diproses sebelumnya.');
        }
    }
}
