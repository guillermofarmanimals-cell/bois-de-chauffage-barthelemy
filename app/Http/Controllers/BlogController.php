<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        return view('blog.index', [
            'posts' => Post::query()->orderBy('position')->get(),
        ]);
    }

    public function show(Post $post): View
    {
        return view('blog.show', ['post' => $post]);
    }
}
