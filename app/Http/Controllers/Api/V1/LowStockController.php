<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\LowStockController as WebLowStockController;
use App\Http\Requests\Api\V1\CatalogItemRequest;
use App\Http\Requests\Api\V1\LowStockItemRequest;
use App\Http\Requests\Api\V1\LowStockMessageRequest;
use App\Models\LowStockCatalogItem;
use App\Models\LowStockItem;
use App\Models\LowStockList;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

/**
 * Low stock lists. Each user has one draft list (same as the web); sending emails it to the
 * nursery's stock recipients via the web LowStockController.
 */
class LowStockController extends ApiController
{
    public function reorder(Request $request)
    {
        $list = $this->draftList($request);
        $this->forwarder()->call(WebLowStockController::class, 'reorderItems', $request->all(), [], [$list]);
        return $this->current($request, 'Items reordered.');
    }

    public function index(Request $request)
    {
        $this->draftList($request);

        return ApiResponse::success($this->mobileData($this->mobile()->lowStock($request)));
    }

    public function catalog()
    {
        $items = LowStockCatalogItem::where('nursery_id', $this->nursery()->id)
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'category', 'supplier']);

        return ApiResponse::list($items);
    }

    public function storeItem(LowStockItemRequest $request)
    {
        $result = $this->forwarder()->call(WebLowStockController::class, 'addItem', $request->validated(), [], [$this->draftList($request)]);

        return $result->ok() ? $this->current($request, 'Item added.', 201) : $result->errorResponse();
    }

    public function destroyItem(Request $request, LowStockItem $item)
    {
        $list = $item->list;
        abort_unless($list && (int) $list->nursery_id === $this->nursery()->id, 404);

        $result = $this->forwarder()->call(WebLowStockController::class, 'deleteItem', [], [], [$list, $item], [], 'DELETE');

        return $result->ok() ? $this->current($request, 'Item removed.') : $result->errorResponse();
    }

    public function updateMessage(LowStockMessageRequest $request)
    {
        $result = $this->forwarder()->call(WebLowStockController::class, 'updateMessage', $request->validated(), [], [$this->draftList($request)]);

        return $result->ok() ? $this->current($request, 'Message saved.') : $result->errorResponse();
    }

    public function send(Request $request)
    {
        $result = $this->forwarder()->call(WebLowStockController::class, 'send', [], [], [$this->draftList($request)]);

        return $result->ok() ? $this->current($request, $result->message ?: 'Low stock list sent.') : $result->errorResponse();
    }

    public function resend(Request $request, LowStockList $list)
    {
        abort_unless((int) $list->nursery_id === $this->nursery()->id, 404);

        $result = $this->forwarder()->call(WebLowStockController::class, 'resend', [], [], [$list]);

        return $result->ok() ? ApiResponse::success(null, $result->message ?: 'Email resent.') : $result->errorResponse();
    }

    public function storeCatalogItem(CatalogItemRequest $request)
    {
        $result = $this->forwarder()->call(WebLowStockController::class, 'storeCatalogItem', $request->validated());

        return $result->ok()
            ? ApiResponse::success($result->data['item'] ?? null, $result->message ?: 'Catalog item saved.', !empty($result->data['already_exists']) ? 200 : 201)
            : $result->errorResponse();
    }

    public function updateCatalogItem(CatalogItemRequest $request, LowStockCatalogItem $catalogItem)
    {
        abort_unless((int) $catalogItem->nursery_id === $this->nursery()->id, 404);

        $result = $this->forwarder()->call(WebLowStockController::class, 'updateCatalogItem', $request->validated(), [], [$catalogItem]);

        return $result->ok()
            ? ApiResponse::success($catalogItem->fresh()->only(['id', 'name', 'category', 'supplier']), 'Catalog item updated.')
            : $result->errorResponse();
    }

    public function destroyCatalogItem(LowStockCatalogItem $catalogItem)
    {
        abort_unless((int) $catalogItem->nursery_id === $this->nursery()->id, 404);

        $result = $this->forwarder()->call(WebLowStockController::class, 'deleteCatalogItem', [], [], [$catalogItem], [], 'DELETE');

        return $result->ok() ? ApiResponse::success(null, 'Catalog item deleted.') : $result->errorResponse();
    }

    /**
     * The user's current draft list, created on demand like the web index page does.
     */
    private function draftList(Request $request): LowStockList
    {
        $nurseryId = $this->nursery()->id;

        return LowStockList::where('nursery_id', $nurseryId)
            ->where('user_id', $request->user()->id)
            ->where('status', 'draft')
            ->latest('id')
            ->first()
            ?? LowStockList::create([
                'nursery_id' => $nurseryId,
                'user_id' => $request->user()->id,
                'status' => 'draft',
            ]);
    }

    private function current(Request $request, string $message, int $status = 200)
    {
        return ApiResponse::success($this->mobileData($this->mobile()->lowStock($request)), $message, $status);
    }
}
