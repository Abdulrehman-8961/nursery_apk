<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Mail\LowStockMail;
use App\Models\LowStockCatalogItem;
use App\Models\LowStockItem;
use App\Models\LowStockList;
use App\Support\StockStarterCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LowStockController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        StockStarterCatalog::ensureForNursery($nursery->id);
        $catalogItems = LowStockCatalogItem::where('nursery_id', $nursery->id)
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'category', 'supplier']);

        $list = LowStockList::with('items')
            ->where('nursery_id', $nursery->id)
            ->where('user_id', $user->id)
            ->where('status', 'draft')
            ->latest('id')
            ->first();

        if (!$list) {
            $list = LowStockList::create([
                'nursery_id' => $nursery->id,
                'user_id' => $user->id,
                'status' => 'draft',
            ]);
            $list->load('items');
        }

        return view('low_stock.index', compact('list', 'nursery', 'catalogItems'));
    }

    public function storeCatalogItem(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $catalogData = $this->validateCatalogItem($request);
        $name = $catalogData['name'];
        $existing = $this->findCatalogItemByName($nursery->id, $name);

        if ($existing) {
            return response()->json([
                'message' => 'This item already exists.',
                'item' => [
                    'id' => $existing->id,
                    'name' => $existing->name,
                    'category' => $existing->category,
                    'supplier' => $existing->supplier,
                ],
                'html' => view('low_stock.partials.catalog_row', ['catalogItem' => $existing])->render(),
                'already_exists' => true,
            ]);
        }

        $item = LowStockCatalogItem::create([
            'nursery_id' => $nursery->id,
            'name' => $name,
            'category' => $catalogData['category'] ?? null,
            'supplier' => $catalogData['supplier'] ?? null,
        ]);

        return response()->json([
            'message' => 'Item added.',
            'item' => [
                'id' => $item->id,
                'name' => $item->name,
                'category' => $item->category,
                'supplier' => $item->supplier,
            ],
            'html' => view('low_stock.partials.catalog_row', ['catalogItem' => $item])->render(),
        ], 201);
    }

    public function updateCatalogItem(Request $request, LowStockCatalogItem $catalogItem)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $this->authorizeCatalogItem($catalogItem, $nursery->id);

        $catalogData = $this->validateCatalogItem($request);
        $name = $catalogData['name'];
        $existing = $this->findCatalogItemByName($nursery->id, $name, $catalogItem->id);

        if ($existing) {
            return response()->json([
                'errors' => [
                    'name' => ['This item already exists.'],
                ],
            ], 422);
        }

        $catalogItem->update([
            'name' => $name,
            'category' => $catalogData['category'] ?? null,
            'supplier' => $catalogData['supplier'] ?? null,
        ]);

        return response()->json([
            'message' => 'Item updated.',
            'item' => [
                'id' => $catalogItem->id,
                'name' => $catalogItem->name,
                'category' => $catalogItem->category,
                'supplier' => $catalogItem->supplier,
            ],
            'html' => view('low_stock.partials.catalog_row', ['catalogItem' => $catalogItem])->render(),
        ]);
    }

    public function deleteCatalogItem(Request $request, LowStockCatalogItem $catalogItem)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $this->authorizeCatalogItem($catalogItem, $nursery->id);

        $catalogItem->delete();

        return response()->json([
            'message' => 'Item deleted.',
            'id' => $catalogItem->id,
        ]);
    }

    public function history()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $sentLists = LowStockList::with(['items', 'user:id,name,email'])
            ->where('nursery_id', $nursery->id)
            ->where('status', 'sent')
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('low_stock.history', compact('nursery', 'sentLists'));
    }

    public function show(LowStockList $list)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ((int) $list->nursery_id !== (int) $nursery->id) {
            abort(403);
        }

        $list->load(['items', 'user:id,name,email']);

        return view('low_stock.show', compact('nursery', 'list'));
    }

    public function exportCsv(LowStockList $list): StreamedResponse
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $this->authorizeReadableList($list, $nursery->id, $user);

        $list->load(['items', 'user:id,name,email', 'nursery']);
        $filename = 'low-stock-' . $list->id . '-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($list) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Low Stock List', '#' . $list->id]);
            fputcsv($out, ['Status', $list->status]);
            fputcsv($out, ['Created By', $list->user?->name ?? '']);
            fputcsv($out, ['Sent At', optional($list->sent_at)->format('Y-m-d H:i') ?? '']);
            fputcsv($out, []);
            fputcsv($out, ['#', 'Item', 'Quantity']);
            foreach ($list->items as $idx => $item) {
                fputcsv($out, [
                    $idx + 1,
                    $item->item,
                    $item->quantity,
                ]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Message / Notes']);
            fputcsv($out, [$list->message ?? '']);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(LowStockList $list)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $this->authorizeReadableList($list, $nursery->id, $user);

        $list->load(['items', 'user:id,name,email', 'nursery.owner']);

        $pdf = Pdf::loadView('pdf.low_stock_report', [
            'nursery' => $nursery,
            'list' => $list,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('low-stock-' . $list->id . '-' . now()->format('Y-m-d') . '.pdf');
    }

    public function addItem(Request $request, LowStockList $list)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $this->authorizeList($list, $nursery->id, $user->id);

        $validated = $request->validate([
            'catalog_item_id' => ['nullable', 'integer'],
            'item' => ['nullable', 'string', 'max:120'],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $itemName = trim((string) ($validated['item'] ?? ''));
        if (!empty($validated['catalog_item_id'])) {
            $catalogItem = LowStockCatalogItem::where('nursery_id', $nursery->id)
                ->find((int) $validated['catalog_item_id']);

            if (!$catalogItem) {
                return response()->json([
                    'errors' => [
                        'catalog_item_id' => ['Select a valid item.'],
                    ],
                ], 422);
            }

            $itemName = $catalogItem->name;
        }

        if ($itemName === '') {
            return response()->json([
                'errors' => [
                    'catalog_item_id' => ['Select an item first.'],
                ],
            ], 422);
        }

        $maxOrder = (int) LowStockItem::where('low_stock_list_id', $list->id)->max('sort_order');

        $item = LowStockItem::create([
            'low_stock_list_id' => $list->id,
            'item' => $itemName,
            'quantity' => isset($validated['quantity']) ? (int) $validated['quantity'] : null,
            'sort_order' => $maxOrder + 1,
        ]);

        return response()->json([
            'id' => $item->id,
            'html' => view('low_stock.partials.item_row', ['item' => $item])->render(),
        ]);
    }

    public function deleteItem(Request $request, LowStockList $list, LowStockItem $item)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $this->authorizeList($list, $nursery->id, $user->id);

        if ((int) $item->low_stock_list_id !== (int) $list->id) {
            abort(404);
        }

        $item->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    public function updateMessage(Request $request, LowStockList $list)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $this->authorizeList($list, $nursery->id, $user->id);

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        $list->update([
            'message' => $validated['message'] ?? null,
        ]);

        return response()->json(['message' => 'Saved.']);
    }

    public function send(Request $request, LowStockList $list)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $this->authorizeList($list, $nursery->id, $user->id);

        $list->load(['items', 'nursery.owner', 'user']);

        if (($list->items?->count() ?? 0) === 0) {
            return response()->json(['message' => 'Add at least one item before sending.'], 422);
        }

        $to = config('mail.low_stock_to') ?: ($list->nursery?->owner?->email ?? null);
        if (!$to) {
            return response()->json(['message' => 'No recipient email configured.'], 422);
        }

        Mail::to($to)->send(new LowStockMail($list));

        $list->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        // Create a fresh draft so the page is ready for the next list.
        $new = LowStockList::create([
            'nursery_id' => $nursery->id,
            'user_id' => $user->id,
            'status' => 'draft',
        ]);

        return response()->json([
            'message' => 'Email sent.',
            'redirect' => route('low-stock.index'),
        ]);
    }

    public function resend(Request $request, LowStockList $list)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ((int) $list->nursery_id !== (int) $nursery->id || $list->status !== 'sent') {
            abort(403);
        }

        $list->load(['items', 'nursery.owner', 'user']);
        if (($list->items?->count() ?? 0) === 0) {
            return response()->json(['message' => 'No items to send.'], 422);
        }

        $to = config('mail.low_stock_to') ?: ($list->nursery?->owner?->email ?? null);
        if (!$to) {
            return response()->json(['message' => 'No recipient email configured.'], 422);
        }

        Mail::to($to)->send(new LowStockMail($list));

        return response()->json(['message' => 'Email resent.']);
    }

    public function reorderItems(Request $request, LowStockList $list)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $this->authorizeList($list, $nursery->id, $user->id);

        $validated = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['integer', 'exists:low_stock_items,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ordered_ids'])));
        $allowed = LowStockItem::where('low_stock_list_id', $list->id)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($allowed) !== count($ids)) {
            abort(403);
        }

        foreach ($ids as $idx => $id) {
            LowStockItem::where('low_stock_list_id', $list->id)->where('id', $id)->update([
                'sort_order' => $idx + 1,
            ]);
        }

        return response()->json(['message' => 'Reordered.']);
    }

    private function authorizeList(LowStockList $list, int $nurseryId, int $userId): void
    {
        if ((int) $list->nursery_id !== $nurseryId || (int) $list->user_id !== $userId || $list->status !== 'draft') {
            abort(403);
        }
    }

    private function authorizeCatalogItem(LowStockCatalogItem $catalogItem, int $nurseryId): void
    {
        if ((int) $catalogItem->nursery_id !== $nurseryId) {
            abort(403);
        }
    }

    private function authorizeReadableList(LowStockList $list, int $nurseryId, $user): void
    {
        if ((int) $list->nursery_id !== $nurseryId) {
            abort(403);
        }

        if ($list->status === 'sent') {
            return;
        }

        if (($user->role ?? null) === 'nursery' || (int) $list->user_id === (int) $user->id) {
            return;
        }

        abort(403);
    }

    private function validateCatalogItem(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:120'],
            'supplier' => ['nullable', 'string', 'max:120'],
        ]);

        $name = trim((string) $validated['name']);
        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => ['Item name is required.'],
            ]);
        }

        return [
            'name' => $name,
            'category' => trim((string) ($validated['category'] ?? '')) ?: null,
            'supplier' => trim((string) ($validated['supplier'] ?? '')) ?: null,
        ];
    }

    private function findCatalogItemByName(int $nurseryId, string $name, ?int $ignoreId = null): ?LowStockCatalogItem
    {
        return LowStockCatalogItem::where('nursery_id', $nurseryId)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();
    }

    private function resolveNursery($user)
    {
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if ($nursery && !$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        return $nursery;
    }
}
