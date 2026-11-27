<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Article;

class ArticleController extends Controller

{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }
    public function index()
    {
        $news = Article::select('id', 'title', 'author', 'content' ,'attachmentUrl','attachmentUrl2','attachmentUrl3', 'created_at')->orderBy('created_at', 'desc')->get();


        $formattedNews = $news->map(function ($article) {
            return [
                'id' => $article->id,
                'title' => $article->title,
                'author' => $article->author,
                'content' => $article->content,
                'attachmentUrl' => $article->attachmentUrl,
                'attachmentUrl2' => $article->attachmentUrl2,
                'attachmentUrl3' => $article->attachmentUrl3,
                'created_at' => $article->created_at->format('l, jS F Y'),
            ];
        });

        return response()->json($formattedNews);
    }

    public function show($id)
        {
            $article = Article::findOrFail($id);
            
            $formattedArticle = [
                'id' => $article->id,
                'title' => $article->title,
                'author' => $article->author,
                'content' => $article->content,
                'attachmentUrl' => $article->attachmentUrl,
                'attachmentUrl2' => $article->attachmentUrl2,
                'attachmentUrl3' => $article->attachmentUrl3,
                'created_at' => $article->created_at->format('l, jS F Y'),
            ];

            return response()->json($formattedArticle);
        }
}

