<?php

namespace App\Http\Controllers;

use App\Models\Call;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CallController extends Controller
{
    public function index()
    {
        $calls = Call::all();

        $calls = $calls->map(function ($call) {
            $agent = User::find($call->agent_id);
            $call->agent_name = $agent ? $agent->name : 'Unknown';
            $call->agent_email = $agent ? $agent->email : '';

            $call->tags = json_decode($call->tags, true) ?? [];

            $call->formatted_duration = sprintf(
                '%02d:%02d:%02d',
                floor($call->duration / 3600),
                floor(($call->duration % 3600) / 60),
                $call->duration % 60
            );

            return $call;
        });

        return Inertia::render('Calls/Index', [
            'calls' => $calls,
        ]);
    }

    public function create()
    {
        $agents = User::all();

        return Inertia::render('Calls/Create', [
            'agents' => $agents,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'caller_name' => 'required|string',
            'caller_phone' => 'required|string',
            'receiver_name' => 'required|string',
            'receiver_phone' => 'required|string',
            'direction' => 'required|string',
            'status' => 'required|string',
        ]);

        Call::unguarded(function () use ($request) {
            Call::create($request->all());
        });

        return redirect()->route('calls.index');
    }

    public function show(string $id)
    {
        $call = Call::find($id);

        if (!$call) {
            abort(404);
        }

        $agent = User::find($call->agent_id);
        $call->agent_name = $agent ? $agent->name : 'Unknown';
        $call->agent_email = $agent ? $agent->email : '';
        $call->tags = json_decode($call->tags, true) ?? [];

        $call->formatted_duration = sprintf(
            '%02d:%02d:%02d',
            floor($call->duration / 3600),
            floor(($call->duration % 3600) / 60),
            $call->duration % 60
        );

        return Inertia::render('Calls/Show', [
            'call' => $call,
        ]);
    }

    public function edit(string $id)
    {
        $call = Call::find($id);

        if (!$call) {
            abort(404);
        }

        $call->tags = json_decode($call->tags, true) ?? [];
        $agents = User::all();

        return Inertia::render('Calls/Edit', [
            'call' => $call,
            'agents' => $agents,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $call = Call::find($id);

        if (!$call) {
            abort(404);
        }

        Call::unguarded(function () use ($call, $request) {
            $call->update($request->all());
        });

        return redirect()->route('calls.show', $call->id);
    }

    public function destroy(string $id)
    {
        $call = Call::find($id);

        if (!$call) {
            abort(404);
        }

        $call->delete();

        return redirect()->route('calls.index');
    }
}
