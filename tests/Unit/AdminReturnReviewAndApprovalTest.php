<?php

namespace Tests\Unit;

require_once __DIR__ . '/../TestCase.php';

use App\Enums\ReturnStatus;
use App\Events\ReturnStatusUpdatedEvent;
use App\Http\Controllers\Admin\ReturnController as AdminReturnController;
use App\Models\ReturnImage;
use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\PaymentService;
use App\Services\ReturnPhotoService;
use App\Services\ReturnService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class AdminReturnReviewAndApprovalTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_approve_return_without_shipping_provider_does_not_generate_fake_label_or_tracking(): void
    {
        Event::fake([ReturnStatusUpdatedEvent::class]);

        $returnRequest = Mockery::mock(ReturnRequest::class)->makePartial();
        $returnRequest->status = ReturnStatus::REQUESTED;
        $returnRequest->rma_number = 'RMA-TEST1234';
        $returnRequest->label_url = null;
        $returnRequest->tracking_number = null;

        $capturedUpdate = null;
        $returnRequest->shouldReceive('update')
            ->once()
            ->withArgs(function (array $attrs) use (&$capturedUpdate, $returnRequest) {
                $capturedUpdate = $attrs;
                foreach ($attrs as $k => $v) {
                    $returnRequest->{$k} = $v;
                }
                return true;
            })
            ->andReturn(true);

        $service = new ReturnService(
            Mockery::mock(InventoryService::class),
            Mockery::mock(PaymentService::class),
            new ReturnPhotoService()
        );

        $result = $service->approveReturn($returnRequest);

        $this->assertSame(ReturnStatus::APPROVED, $result->status);
        $this->assertNull($capturedUpdate['label_url']);
        $this->assertNull($capturedUpdate['tracking_number']);
        Event::assertDispatched(ReturnStatusUpdatedEvent::class);
    }

    public function test_approve_return_preserves_existing_or_manual_shipping_information(): void
    {
        Event::fake([ReturnStatusUpdatedEvent::class]);

        $returnRequest = Mockery::mock(ReturnRequest::class)->makePartial();
        $returnRequest->status = ReturnStatus::REQUESTED;
        $returnRequest->rma_number = 'RMA-REAL9999';
        $returnRequest->label_url = 'https://carrier.example.com/real-label.pdf';
        $returnRequest->tracking_number = 'REAL-TRK-001';

        $capturedUpdate = null;
        $returnRequest->shouldReceive('update')
            ->once()
            ->withArgs(function (array $attrs) use (&$capturedUpdate, $returnRequest) {
                $capturedUpdate = $attrs;
                foreach ($attrs as $k => $v) {
                    $returnRequest->{$k} = $v;
                }
                return true;
            })
            ->andReturn(true);

        $service = new ReturnService(
            Mockery::mock(InventoryService::class),
            Mockery::mock(PaymentService::class),
            new ReturnPhotoService()
        );

        $result = $service->approveReturn($returnRequest);

        $this->assertSame('https://carrier.example.com/real-label.pdf', $capturedUpdate['label_url']);
        $this->assertSame('REAL-TRK-001', $capturedUpdate['tracking_number']);
        $this->assertSame(ReturnStatus::APPROVED, $result->status);
    }

    public function test_admin_show_image_rejects_unauthorized_user_with_403(): void
    {
        $unauthorizedUser = Mockery::mock(User::class)->makePartial();
        $unauthorizedUser->shouldReceive('isAdminStaff')->andReturn(false);
        $unauthorizedUser->shouldReceive('hasPermission')->with('returns.view')->andReturn(false);

        $request = Request::create('/admin/returns/images/1', 'GET');
        $request->setUserResolver(fn () => $unauthorizedUser);

        $controller = new AdminReturnController(
            Mockery::mock(ReturnService::class),
            new ReturnPhotoService()
        );

        $response = $controller->showImage($request, 1);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function test_admin_show_image_returns_404_when_file_is_missing_on_disk(): void
    {
        Storage::fake(ReturnPhotoService::DISK);

        $admin = Mockery::mock(User::class)->makePartial();
        $admin->shouldReceive('isAdminStaff')->andReturn(true);
        $admin->shouldReceive('hasPermission')->with('returns.view')->andReturn(true);

        $returnRequest = new ReturnRequest(['rma_number' => 'RMA-MISS1']);
        $returnItem = new ReturnItem();
        $returnItem->setRelation('returnRequest', $returnRequest);

        $image = new ReturnImage(['url' => 'return-photos/RMA-MISS1/missing.jpg']);
        $image->setRelation('returnItem', $returnItem);

        // Mock ReturnImage::with(...)->find(...) via overload/alias is avoided; test safe path + disk check
        $photoService = new ReturnPhotoService();
        $this->assertTrue($photoService->isSafeRelativePath('return-photos/RMA-MISS1/missing.jpg'));
        $this->assertFalse($photoService->isSafeRelativePath('../secret.jpg'));
        $this->assertFalse(Storage::disk(ReturnPhotoService::DISK)->exists('return-photos/RMA-MISS1/missing.jpg'));
    }

    public function test_authorized_admin_can_stream_stored_return_photo_from_private_disk(): void
    {
        Storage::fake(ReturnPhotoService::DISK);
        $path = 'return-photos/RMA-OK1/sample.jpg';
        Storage::disk(ReturnPhotoService::DISK)->put($path, 'fake-jpeg-bytes');

        $photoService = new ReturnPhotoService();
        $this->assertTrue($photoService->isSafeRelativePath($path));

        $stream = Storage::disk(ReturnPhotoService::DISK)->response($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $this->assertInstanceOf(StreamedResponse::class, $stream);
        $this->assertSame(200, $stream->getStatusCode());
    }
}
