<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pipeline\SearchPipelinesRequest;
use App\Http\Requests\Pipeline\StorePipelineRequest;
use App\Http\Requests\Pipeline\UpdatePipelineRequest;
use App\Http\Resources\PipelineResource;
use App\Models\Pipeline;
use App\Services\PipelineRunner;
use App\Services\PipelineSearch\PipelineSearchService;
use App\Services\PipelineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PipelineController extends Controller
{
    public function __construct(
        private readonly PipelineService $pipelines,
        private readonly PipelineRunner $runner,
        private readonly PipelineSearchService $search,
    ) {}

    /**
     * List the pipelines visible to the user, including their nodes.
     * Optional, freely combinable search criteria:
     *   ?name=...            name contains
     *   ?node_type=sort      has a node of this type
     *   ?field=...&value=... attribute search (name, description, on_error)
     *   ?per_page=10         opt-in pagination (default: full list)
     *
     * GET /api/pipeline/all
     */
    public function all(SearchPipelinesRequest $request): AnonymousResourceCollection
    {
        $query = $this->search->apply(
            Pipeline::query()
                ->visibleTo($request->user())
                ->with(['nodes', 'owner', 'permissions.role']),
            $request->validated(),
        );

        if ($request->filled('per_page')) {
            return PipelineResource::collection(
                $query->paginate($request->integer('per_page'))->withQueryString()
            );
        }

        return PipelineResource::collection($query->get());
    }

    /**
     * Create a pipeline with its ordered nodes and access rules.
     *
     * POST /api/pipelines
     */
    public function store(StorePipelineRequest $request): JsonResponse
    {
        $pipeline = $this->pipelines->create($request->user(), $request->validated());

        return PipelineResource::make($pipeline->load(['owner', 'permissions.role']))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a single pipeline with its nodes.
     *
     * GET /api/pipelines/{pipeline}
     */
    public function show(Pipeline $pipeline): PipelineResource
    {
        Gate::authorize('view', $pipeline);

        return PipelineResource::make($pipeline->load(['nodes', 'owner', 'permissions.role']));
    }

    /**
     * Update a pipeline; given node or permission lists replace existing ones.
     *
     * PUT/PATCH /api/pipelines/{pipeline}
     */
    public function update(UpdatePipelineRequest $request, Pipeline $pipeline): PipelineResource
    {
        Gate::authorize('update', $pipeline);

        $pipeline = $this->pipelines->update($pipeline, $request->validated());

        return PipelineResource::make($pipeline->load(['owner', 'permissions.role']));
    }

    /**
     * Delete a pipeline and its nodes.
     *
     * DELETE /api/pipelines/{pipeline}
     */
    public function destroy(Pipeline $pipeline): JsonResponse
    {
        Gate::authorize('delete', $pipeline);

        $this->pipelines->delete($pipeline);

        return response()->json(null, 204);
    }

    /**
     * Execute a pipeline and return the transformed data.
     *
     * POST /api/pipelines/run/{pipeline}
     */
    public function run(Pipeline $pipeline): JsonResponse
    {
        Gate::authorize('execute', $pipeline);

        $result = $this->runner->run($pipeline);

        if (! $result->succeeded()) {
            return response()->json([
                'message' => $result->error,
                'trace' => $result->traceToArray(),
            ], 422);
        }

        return response()->json([
            'data' => $result->documents,
            'trace' => $result->traceToArray(),
        ]);
    }
}
