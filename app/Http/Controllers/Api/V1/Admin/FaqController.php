<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Traits\VectorizesContent;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    use VectorizesContent;

    public function index()
    {
        return response()->json(Faq::orderBy('sort_order', 'asc')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|string|max:255',
            'question' => 'required|string|max:255',
            'answer' => 'required|string',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $faq = Faq::create($validated);

        $textToEmbed = "Category: {$faq->category}. Question: {$faq->question} Answer: {$faq->answer}";
        $embedding = $this->getGeminiEmbedding($textToEmbed);
        
        if ($embedding) {
            $faq->update(['embedding' => $embedding]);
        }

        return response()->json($faq, 201);
    }

    public function show($id)
    {
        return response()->json(Faq::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $faq = Faq::findOrFail($id);

        $validated = $request->validate([
            'category' => 'sometimes|required|string|max:255',
            'question' => 'sometimes|required|string|max:255',
            'answer' => 'sometimes|required|string',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $faq->update($validated);

        $textToEmbed = "Category: {$faq->category}. Question: {$faq->question} Answer: {$faq->answer}";
        $embedding = $this->getGeminiEmbedding($textToEmbed);
        
        if ($embedding) {
            $faq->update(['embedding' => $embedding]);
        }

        return response()->json($faq);
    }

    public function destroy($id)
    {
        Faq::findOrFail($id)->delete();
        return response()->json(['status' => 'success']);
    }
}