<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\Priority;
use App\Enums\RequestStatus;
use App\Models\Category;
use App\Models\RequestActivity;
use App\Models\RequestAttachment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class RequestSubmissionService
{
    public function __construct(private readonly TicketNumberService $ticketNumbers) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $files
     */
    public function create(User $requester, array $data, array $files = []): ServiceRequest
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($requester, $data, $files, &$storedPaths): ServiceRequest {
                $category = Category::query()->findOrFail($data['category_id']);
                $priority = $category->default_priority;
                $slaHours = $priority === Priority::Urgent
                    ? intdiv($category->sla_hours + 1, 2)
                    : $category->sla_hours;
                $createdAt = now();

                $serviceRequest = ServiceRequest::create([
                    'ticket_no' => $this->ticketNumbers->next(),
                    'type' => $data['type'],
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'requester_id' => $requester->id,
                    'category_id' => $category->id,
                    'department_id' => $category->department_id,
                    'location_id' => $data['location_id'] ?? null,
                    'location_detail' => $data['location_detail'] ?? null,
                    'priority' => $priority,
                    'status' => RequestStatus::Pending,
                    'due_at' => $createdAt->copy()->addHours($slaHours),
                    'created_at' => $createdAt,
                ]);

                RequestActivity::create([
                    'request_id' => $serviceRequest->id,
                    'user_id' => $requester->id,
                    'action' => ActivityAction::Created,
                    'to_value' => $serviceRequest->status->value,
                ]);

                foreach ($files as $file) {
                    $path = $file->store("requests/{$serviceRequest->id}", 'local');

                    if (! is_string($path)) {
                        throw new RuntimeException('The attachment could not be stored.');
                    }

                    $storedPaths[] = $path;

                    RequestAttachment::create([
                        'request_id' => $serviceRequest->id,
                        'uploaded_by' => $requester->id,
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                        'size_kb' => (int) ceil($file->getSize() / 1024),
                    ]);
                }

                return $serviceRequest->load(['category', 'department', 'location', 'attachments']);
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }
    }
}
