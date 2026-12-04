<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ReportStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Report;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\NewReportNotification;
use App\Notifications\ReportHandledNotification;
use App\Services\ChatService;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModerationAndReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    private function review(int $rating = 1): Review
    {
        $order = Order::factory()->status(OrderStatus::Completed)->create();

        return Review::query()->forceCreate([
            'order_id' => $order->id, 'buyer_id' => $order->buyer_id, 'seller_id' => $order->seller_id,
            'rating' => $rating, 'comment' => 'Penjual kasar sekali',
        ]);
    }

    public function test_admin_approves_held_product(): void
    {
        $product = Product::factory()->create(['status' => ProductStatus::Held, 'held_reason' => 'Kata terlarang']);

        $this->actingAs($this->admin)->get('/admin/moderation')->assertOk()->assertSee($product->name);
        $this->post("/admin/products/{$product->id}/approve")->assertSessionHas('success');

        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.approved', 'target_id' => $product->id]);
    }

    public function test_hide_product_requires_reason(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/hide", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/admin/products/{$product->id}/hide", ['reason' => 'Barang ilegal'])->assertSessionHas('success');

        $this->assertSame(ProductStatus::Hidden, $product->fresh()->status);
        $this->post("/admin/products/{$product->id}/unhide");
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
    }

    public function test_hiding_review_removes_it_from_rating(): void
    {
        $review = $this->review(1);
        app(ReviewService::class)->recalculate($review->seller_id);
        $this->assertSame(1, $review->seller->sellerProfile->fresh()->rating_count);

        $this->actingAs($this->admin)->post("/admin/reviews/{$review->id}/hide", ['reason' => 'Bahasa kasar'])->assertSessionHas('success');

        $this->assertTrue($review->fresh()->is_hidden);
        $this->assertSame(0, $review->seller->sellerProfile->fresh()->rating_count);
        $this->assertDatabaseHas('audit_logs', ['action' => 'review.hidden', 'target_id' => $review->id]);
    }

    public function test_moderation_forbidden_for_seller(): void
    {
        $product = Product::factory()->create(['status' => ProductStatus::Held]);
        $seller = $product->trip->seller;

        $this->actingAs($seller)->post("/admin/products/{$product->id}/approve")->assertForbidden();
        $this->assertSame(ProductStatus::Held, $product->fresh()->status);
    }

    public function test_user_reports_trip_and_admins_are_notified(): void
    {
        Notification::fake();
        $trip = Trip::factory()->open()->create();
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post('/reports', [
            'type' => 'trip', 'id' => $trip->id, 'reason' => 'fraud', 'description' => 'Minta transfer di luar aplikasi',
            'evidence' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHas('success');

        $report = Report::query()->sole();
        $this->assertTrue($report->reportable->is($trip));
        $this->assertSame(ReportStatus::Open, $report->status);
        Storage::disk('local')->assertExists($report->evidence_path);
        Notification::assertSentTo($this->admin, NewReportNotification::class);

        // Bukti hanya untuk pelapor & admin.
        $this->actingAs(User::factory()->create())->get("/files/reports/{$report->id}")->assertForbidden();
        $this->actingAs($this->admin)->get("/files/reports/{$report->id}")->assertOk();
    }

    public function test_report_rules(): void
    {
        $trip = Trip::factory()->open()->create();
        $reporter = User::factory()->create();

        $this->actingAs($trip->seller)->post('/reports', ['type' => 'trip', 'id' => $trip->id, 'reason' => 'spam'])->assertSessionHas('error');
        $this->actingAs($reporter)->post('/reports', ['type' => 'trip', 'id' => $trip->id, 'reason' => 'other'])->assertSessionHasErrors('description');
        $this->post('/reports', ['type' => 'order', 'id' => 1, 'reason' => 'spam'])->assertSessionHasErrors('type');
        $this->post('/reports', ['type' => 'trip', 'id' => 999999, 'reason' => 'spam'])->assertNotFound();

        $this->post('/reports', ['type' => 'trip', 'id' => $trip->id, 'reason' => 'spam'])->assertSessionHas('success');
        $this->post('/reports', ['type' => 'trip', 'id' => $trip->id, 'reason' => 'spam'])->assertSessionHas('error');
        $this->assertSame(1, Report::query()->count());
    }

    public function test_only_participants_can_report_a_message(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->seller()->create();
        $chat = app(ChatService::class);
        $message = $chat->send($chat->startBuyerSeller($buyer, $seller), $seller, 'Transfer ke rekening pribadi saja ya');

        $this->actingAs(User::factory()->create())->post('/reports', ['type' => 'message', 'id' => $message->id, 'reason' => 'fraud'])->assertNotFound();
        $this->actingAs($buyer)->post('/reports', ['type' => 'message', 'id' => $message->id, 'reason' => 'fraud'])->assertSessionHas('success');

        // Setelah dilaporkan, admin boleh membuka percakapan itu (dan aksesnya diaudit).
        $this->actingAs($this->admin)->get("/chat/{$message->conversation_id}")->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'chat.admin_viewed', 'target_id' => $message->conversation_id]);
    }

    public function test_admin_resolves_report_and_reporter_is_notified(): void
    {
        Notification::fake();
        $reporter = User::factory()->create();
        $review = $this->review();
        $this->actingAs($reporter)->post('/reports', ['type' => 'review', 'id' => $review->id, 'reason' => 'abusive']);
        $report = Report::query()->sole();

        $this->actingAs($this->admin)->get('/admin/reports')->assertOk()->assertSee('Kasar/pelecehan');
        $this->get("/admin/reports/{$report->id}")->assertOk()->assertSee('Penjual kasar sekali');

        $this->post("/admin/reports/{$report->id}", ['status' => 'resolved'])->assertSessionHasErrors('note');
        $this->post("/admin/reports/{$report->id}", ['status' => 'resolved', 'note' => 'Ulasan sudah disembunyikan'])->assertRedirect('/admin/reports');

        $this->assertSame(ReportStatus::Resolved, $report->fresh()->status);
        $this->assertSame($this->admin->id, $report->fresh()->handled_by);
        Notification::assertSentTo($reporter, ReportHandledNotification::class);
    }
}
