<?php namespace AndreiShilov\ShortLink\Controllers;

use AndreiShilov\ShortLink\Models\Link;
use Cms\Classes\Controller;
use Illuminate\Http\Request;

class Go extends Controller
{
    public function __invoke(Request $request, $code)
    {
        $link = Link::where('code', $code)->get(['link'])->first();
        if ($link) {
            return redirect($link->link, 301);
        } else {
            return $this->run('404');
        }
    }
}
