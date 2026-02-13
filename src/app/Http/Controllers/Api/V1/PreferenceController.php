<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserPreference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Traits\ResponseTrait;

class PreferenceController extends Controller
{
    use ResponseTrait;

    public function show(Request $request)
    {
        $user = $request->user();
        $preferences = $user->preference;

        if (!$preferences) {
            return $this->successResponse('Preferences retrieved successfully', [
                'user_id' => $user->id,
                'sources' => [],
                'categories' => [],
                'authors' => [],
            ]);
        }

        return $this->successResponse('Preferences retrieved successfully', $preferences);
    }

    public function update(Request $request)
    {
        $request->validate([
            'sources' => 'nullable|array',
            'sources.*' => 'string',
            'categories' => 'nullable|array',
            'categories.*' => 'string',
            'authors' => 'nullable|array',
            'authors.*' => 'string',
        ]);

        $user = $request->user();

        $preferences = $user->preference()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'sources' => $request->input('sources', []),
                'categories' => $request->input('categories', []),
                'authors' => $request->input('authors', []),
            ]
        );

        return $this->successResponse('Preferences updated successfully', $preferences);
    }
}
