<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pipeline\StorePipelineRequest;
use App\Http\Requests\Pipeline\UpdatePipelineRequest;
use App\Http\Resources\PipelineResource;
use App\Models\Pipeline;
use App\Services\PipelineRunner;
use App\Services\PipelineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PipelineController extends Controller
{
    public function __construct(
        private readonly PipelineService $pipelines,
        private readonly PipelineRunner $runner,
    ) {}

    /**
     * List all pipelines, including their nodes.
     *
     * GET /api/pipeline/all
     */
    public function all(Request $request): AnonymousResourceCollection
    {
        $pipelines = Pipeline::query()
            ->with(['nodes', 'owner'])
            ->get();

        return PipelineResource::collection($pipelines);
    }

    /**
     * Create a pipeline with its ordered nodes.
     *
     * POST /api/pipelines
     */
    public function store(StorePipelineRequest $request): JsonResponse
    {
        $pipeline = $this->pipelines->create($request->user(), $request->validated());

        return PipelineResource::make($pipeline->load('owner'))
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
        return PipelineResource::make($pipeline->load(['nodes', 'owner']));
    }

    /**
     * Update a pipeline; a given node list replaces the existing one.
     *
     * PUT/PATCH /api/pipelines/{pipeline}
     */
    public function update(UpdatePipelineRequest $request, Pipeline $pipeline): PipelineResource
    {
        $pipeline = $this->pipelines->update($pipeline, $request->validated());

        return PipelineResource::make($pipeline->load('owner'));
    }

    /**
     * Delete a pipeline and its nodes.
     *
     * DELETE /api/pipelines/{pipeline}
     */
    public function destroy(Pipeline $pipeline): JsonResponse
    {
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
