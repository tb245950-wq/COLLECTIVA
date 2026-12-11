<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAudit;
use App\Models\Event;
use App\Models\PartnershipCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PartnershipController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('create', Event::class);
        $events = Event::query()->orderByDesc('year')->orderByDesc('id')->get(['id', 'name', 'year']);
        $event = $request->has('event') ? $events->find($request->integer('event')) : $events->first();
        abort_if($request->has('event') && ! $event, 404);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'category' => ['nullable', 'integer'],
            'visibility' => ['nullable', Rule::in(['draft', 'published'])],
        ]);
        $partners = $event?->partners()
            ->when(filled($filters['q'] ?? null), fn ($q) => $q->whereLike('name', '%'.$filters['q'].'%'))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('partnership_category_id', $category))
            ->when($filters['visibility'] ?? null, fn ($q, $visibility) => $q->where('is_published', $visibility === 'published'))
            ->orderBy('display_order')->orderBy('id')->paginate(24)->withQueryString();

        return Inertia::render('admin/partners/Index', [
            'events' => $events, 'eventId' => $event?->id, 'categories' => $event?->partnershipCategories()->get() ?? [],
            'partners' => $partners, 'filters' => $filters,
            'maxKb' => config('collectiva.logo_max_kb'), 'maxDimension' => config('collectiva.logo_max_dimension'),
        ]);
    }

    public function category(Request $request, Event $event, ?int $category = null): RedirectResponse
    {
        $this->authorize('update', $event);
        $item = $category === null ? $event->partnershipCategories()->make() : $event->partnershipCategories()->findOrFail($category);
        $unique = Rule::unique('partnership_categories')->where('event_id', $event->id);
        if ($item->exists) {
            $unique->ignore($item);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', $unique],
            'visual_priority' => ['required', 'integer', 'between:1,3'],
            'display_order' => ['required', 'integer', 'between:0,9999'],
            'is_active' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($request, $item, $data, $category): void {
            $item->fill($data)->save();
            $this->audit($request, $category ? 'partner_category.updated' : 'partner_category.created', $item, ['active' => $item->is_active]);
        });

        return back()->with('status', 'Kategori tersimpan.');
    }

    public function deleteCategory(Request $request, Event $event, int $category): RedirectResponse
    {
        $this->authorize('update', $event);
        DB::transaction(function () use ($event, $category, $request): void {
            $item = $event->partnershipCategories()->lockForUpdate()->findOrFail($category);
            if ($item->partners()->exists()) {
                throw ValidationException::withMessages(['category' => 'Pindahkan partner ke kategori lain sebelum menghapus kategori ini.']);
            }
            $item->delete();
            $this->audit($request, 'partner_category.deleted', $item);
        });

        return back()->with('status', 'Kategori dihapus.');
    }

    public function save(Request $request, Event $event, ?int $partner = null): RedirectResponse
    {
        $this->authorize('update', $event);
        $dimension = (int) config('collectiva.logo_max_dimension');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'website_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'description' => ['nullable', 'string', 'max:500'],
            'display_order' => ['required', 'integer', 'between:0,9999'],
            'partnership_category_id' => ['required', 'integer', Rule::exists(PartnershipCategory::class, 'id')->where('event_id', $event->id)],
            'is_published' => ['required', 'boolean'],
            'logo' => ['bail', $partner ? 'nullable' : 'required', 'file', 'max:'.config('collectiva.logo_max_kb'), 'extensions:png,webp,jpg,jpeg', 'mimetypes:image/png,image/jpeg,image/webp', "dimensions:min_width=1,min_height=1,max_width=$dimension,max_height=$dimension"],
        ]);
        unset($data['logo']);
        $disk = Storage::disk('partner-logos');
        $replacement = null;
        $file = $request->file('logo');
        if ($file !== null) {
            $extension = match ($file->getMimeType()) {
                'image/png' => 'png',
                'image/jpeg' => 'jpg',
                'image/webp' => 'webp',
                default => throw ValidationException::withMessages(['logo' => 'Pilih gambar PNG, JPEG, atau WebP.']),
            };
            $replacement = (string) Str::uuid().'.'.$extension;
            $disk->putFileAs('', $file, $replacement);
            $data['logo_path'] = $replacement;
        }

        try {
            $oldPath = DB::transaction(function () use ($request, $event, $partner, $data): ?string {
                $item = $partner === null ? $event->partners()->make() : $event->partners()->lockForUpdate()->findOrFail($partner);
                $oldPath = $item->exists ? $item->logo_path : null;
                $item->fill($data)->save();
                $this->audit($request, $partner ? 'partner.updated' : 'partner.created', $item, ['published' => $item->is_published, 'logo_changed' => isset($data['logo_path'])]);

                return $oldPath;
            });
        } catch (Throwable $exception) {
            if ($replacement !== null) {
                $disk->delete($replacement);
            }
            throw $exception;
        }
        if ($replacement !== null && $oldPath !== null) {
            $disk->delete($oldPath);
        }

        return back()->with('status', 'Informasi partner tersimpan.');
    }

    public function destroy(Request $request, Event $event, int $partner): RedirectResponse
    {
        $this->authorize('update', $event);
        $oldPath = DB::transaction(function () use ($request, $event, $partner): string {
            $item = $event->partners()->lockForUpdate()->findOrFail($partner);
            $item->delete();
            $this->audit($request, 'partner.deleted', $item);

            return $item->logo_path;
        });
        Storage::disk('partner-logos')->delete($oldPath);

        return back()->with('status', 'Partner dihapus.');
    }

    public function logo(Event $event, int $partner): StreamedResponse
    {
        $this->authorize('update', $event);

        return $event->partners()->findOrFail($partner)->logoResponse();
    }

    /** @param array<string, bool> $metadata */
    private function audit(Request $request, string $action, Model $item, array $metadata = []): void
    {
        AdminAudit::create(['user_id' => $request->user()?->id, 'subject_type' => $item::class, 'subject_id' => $item->getKey(), 'action' => $action, 'metadata' => $metadata]);
    }
}
