<?php

namespace App\Http\Controllers\Admin;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\ProjectInvoiceSyncService;

class ProjectController extends Controller
{
    public function index()
    {
        $projects = Project::with(['client', 'latestInvoice'])
            ->withCount(['files', 'procurementDocuments', 'invoices'])
            ->latest()
            ->paginate(\App\Support\Pagination::perPage());

        return view(
            'admin.projects.index',
            compact('projects'),
        );
    }

    public function create()
    {
        $clients = Client::query()->orderBy('company')->orderBy('name')->get();

        return view(
            'admin.projects.create',
            compact('clients'),
        );
    }

    public function store(Request $request)
    {
        $project = Project::create($this->validatedProjectData($request));

        Notification::create([
            'client_id' => $project->client_id,
            'title' => 'Project Baru',
            'message' => 'Project baru dibuat: '.$project->title,
        ]);

        return redirect()
            ->route('projects.index')
            ->with(
                'success',
                'Project berhasil dibuat',
            );
    }



    public function edit(Project $project)
    {
        $clients = Client::query()->orderBy('company')->orderBy('name')->get();

        return view(
            'admin.projects.edit',
            compact(
                'project',
                'clients',
            )
        );
    }

    public function update(Request $request, Project $project)
    {
        $project->update($this->validatedProjectData($request));

        app(ProjectInvoiceSyncService::class)
            ->syncOpenInvoicesFromProject($project->fresh());

        Notification::create([

            'client_id' => $project->client_id,

            'title' => 'Project Diperbarui',

            'message' =>
                'Project "' .
                $project->title .
                '" telah diperbarui.',

        ]);

        return redirect()
            ->route('projects.index')
            ->with(
                'success',
                'Project berhasil diperbarui'
            );
    }

    public function destroy(Project $project)
    {
        $project->loadMissing('procurementPackage.files');

        if ($project->procurementPackage) {
            $vendorFilePaths = $project->procurementPackage->files
                ->pluck('file_path')
                ->filter()
                ->values()
                ->all();

            if ($vendorFilePaths !== []) {
                \Storage::disk('local')->delete($vendorFilePaths);
            }
        }

        foreach ($project->files as $file) {

            if (
                $file->file_path &&
                \Storage::disk('public')->exists(
                    $file->file_path
                )
            ) {

                \Storage::disk('public')->delete(
                    $file->file_path
                );
            }

            $file->delete();
        }

        $project->delete();

        return back()->with(
            'success',
            'Project berhasil dihapus'
        );
    }

    private function validatedProjectData(Request $request): array
    {
        $data = $request->validate([
            'client_id' => 'required|integer|exists:clients,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',
            'budget' => 'nullable|numeric|min:0|max:9999999999999',
            'status' => 'required|in:pending,progress,completed,cancelled',
            'late_fee_active' => 'nullable|boolean',
            'late_fee_per_month' => 'nullable|required_if:late_fee_active,1|numeric|min:0|max:9999999999999',
            'deadline' => 'nullable|date',
            'progress' => 'nullable|integer|min:0|max:100',
        ]);

        $data['late_fee_active'] = $request->boolean('late_fee_active');
        $data['late_fee_per_month'] = $data['late_fee_active']
            ? ($data['late_fee_per_month'] ?? null)
            : null;
        $data['progress'] = (int) ($data['progress'] ?? 0);

        if ($data['status'] === 'cancelled') {
            return $data;
        }

        if ($data['status'] === 'completed') {
            $data['progress'] = 100;
        } elseif ($data['progress'] >= 100) {
            $data['status'] = 'completed';
        } elseif ($data['progress'] > 0) {
            $data['status'] = 'progress';
        } else {
            $data['status'] = 'pending';
        }

        return $data;
    }
}
