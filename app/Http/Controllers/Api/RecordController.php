<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRecordRequest;
use App\Http\Requests\Api\UpdateRecordRequest;
use App\Http\Resources\Api\RecordResource;
use App\Models\OneToManyPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class RecordController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
        ]);

        $records = OneToManyPost::query()
            ->with('user')
            ->when(
                ! $request->user()->isAdmin(),
                fn ($query) => $query->whereBelongsTo($request->user()),
            )
            ->when(
                filled($validated['search'] ?? null),
                function ($query) use ($validated): void {
                    $search = $validated['search'];

                    $query->where(function ($query) use ($search): void {
                        $query->where('title', 'like', "%{$search}%")
                            ->orWhere('body', 'like', "%{$search}%");
                    });
                },
            )
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return RecordResource::collection($records);
    }

    public function store(StoreRecordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $attachment = $request->file('attachment');
        unset($validated['attachment']);

        if ($attachment !== null) {
            $validated['attachment_path'] = $attachment->store('records', 'public');
        }

        $record = $request->user()->posts()->create($validated);

        return (new RecordResource($record->load('user')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(OneToManyPost $record): RecordResource
    {
        Gate::authorize('view', $record);

        return new RecordResource($record->load('user'));
    }

    public function update(UpdateRecordRequest $request, OneToManyPost $record): RecordResource
    {
        $validated = $request->validated();
        $attachment = $request->file('attachment');
        unset($validated['attachment']);
        $oldAttachmentPath = $record->attachment_path;

        if ($attachment !== null) {
            $validated['attachment_path'] = $attachment->store('records', 'public');
        }

        $record->update($validated);

        if ($attachment !== null && $oldAttachmentPath !== null) {
            Storage::disk('public')->delete($oldAttachmentPath);
        }

        return new RecordResource($record->load('user'));
    }

    public function destroy(OneToManyPost $record): JsonResponse
    {
        Gate::authorize('delete', $record);
        $attachmentPath = $record->attachment_path;
        $record->delete();

        if ($attachmentPath !== null) {
            Storage::disk('public')->delete($attachmentPath);
        }

        return response()->json(status: 204);
    }
}
