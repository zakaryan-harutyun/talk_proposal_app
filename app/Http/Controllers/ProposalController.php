<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\StoreProposalRequest;
use App\Http\Requests\UpdateProposalRequest;
use App\Http\Resources\ProposalResource;

class ProposalController extends Controller
{
    public function index(Request $request)
    {
        $query = Proposal::with(['tags', 'user.role', 'reviews.reviewer']);

        if ($request->user()->isSpeaker()) {
            $query->where('user_id', $request->user()->id);
        }

        // Apply tag filter
        if ($request->has('tags')) {
            $tagNames = explode(',', $request->query('tags'));
            $query->whereHas('tags', function ($q) use ($tagNames) {
                $q->whereIn('name', $tagNames);
            });
        }

        // Apply title search
        if ($request->has('search')) {
            $searchTerm = $request->query('search');
            $query->where('title', 'like', '%' . $searchTerm . '%');
        }

        $proposals = $query->latest()->get();

        return ProposalResource::collection($proposals);
    }

    public function store(StoreProposalRequest $request)
    {
        $user = $request->user();

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('proposals', 'public');
        }

        $proposal = $user->proposals()->create([
            'title' => $request->validated('title'),
            'description' => $request->validated('description'),
            'file_path' => $filePath,
            'status' => 'pending',
        ]);

        if ($request->has('tags')) {
            $tagIds = [];
            foreach ($request->validated('tags') as $tagName) {
                $tag = Tag::firstOrCreate(['name' => $tagName]);
                $tagIds[] = $tag->id;
            }
            $proposal->tags()->sync($tagIds);
        }

        return new ProposalResource($proposal->load('tags', 'user.role'));
    }

    public function show(Proposal $proposal)
    {
        $user = request()->user();
        if ($user->isSpeaker() && $proposal->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return new ProposalResource($proposal->load('user.role', 'tags', 'reviews.reviewer'));
    }

    public function update(UpdateProposalRequest $request, Proposal $proposal)
    {
        $filePath = $proposal->file_path;
        if ($request->hasFile('file')) {
            if ($filePath) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = $request->file('file')->store('proposals', 'public');
        }

        $proposal->update([
            'title' => $request->validated('title'),
            'description' => $request->validated('description'),
            'file_path' => $filePath,
            'status' => $request->user()->isAdministrator() ? $request->validated('status') : $proposal->status,
        ]);

        if ($request->has('tags')) {
            $tagIds = [];
            foreach ($request->validated('tags') as $tagName) {
                $tag = Tag::firstOrCreate(['name' => $tagName]);
                $tagIds[] = $tag->id;
            }
            $proposal->tags()->sync($tagIds);
        } else {
            $proposal->tags()->detach();
        }

        return new ProposalResource($proposal->load('tags', 'user.role'));
    }

    public function destroy(Proposal $proposal)
    {
        $user = request()->user();

        if (!$user->isAdministrator() && $proposal->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized to delete this proposal.'], 403);
        }

        if ($proposal->file_path) {
            Storage::disk('public')->delete($proposal->file_path);
        }
        $proposal->delete();

        return response()->json(['message' => 'Proposal deleted successfully'], 200);
    }

    public function changeStatus(Request $request, Proposal $proposal)
    {
        $user = $request->user();

        if (!$user->isAdministrator()) {
            return response()->json(['message' => 'Only administrators can change proposal status.'], 403);
        }

        $request->validate([
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $proposal->update(['status' => $request->status]);

        return new ProposalResource($proposal);
    }
}
