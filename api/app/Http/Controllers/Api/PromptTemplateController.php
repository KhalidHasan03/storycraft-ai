<?php

namespace App\Http\Controllers\Api;

use App\Models\PromptTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromptTemplateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PromptTemplate::query()->where('is_active', true);

        if ($request->filled('locale')) {
            $locale = $request->validate(['locale' => ['string', 'max:8']])['locale'];
            $query->whereIn('locale', [$locale, 'en']);
        }

        return $this->paginated($query->orderBy('agent')->orderBy('key')->cursorPaginate($this->limit($request)));
    }
}
