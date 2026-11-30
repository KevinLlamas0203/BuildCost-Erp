<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBudgetItemRequest;
use App\Http\Requests\BudgetItemRequestResource;
use App\Http\Resources\ProjectResource;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ProjectBudgetController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBudgetItemRequest $request, Project $project): JsonResponse
    {
        $validated = $request->validate();

        $budgetItem = DB::transaction(function () use ($project, $validated) {
            $item = $project->budgetItems()->create($validated);
            $project->update(['total_budget' => $project->budgetItems()->sum('allocated_amount')]);
            return $item;
        });

        return (new ProjectResource($budgetItem))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Project $project): ProjectResource
    {
        $project->load(['budgetItems' => fn($q)=> $q->withCount('expenses')]);
        return new ProjectResource($project);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
