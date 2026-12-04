<?php
namespace App\Http\Controllers;

abstract class Controller
{
    /** Run a money operation; business-rule errors come back as a flash message. */
    protected function attempt(\Closure $f, string $ok, $to = null)
    {
        try {
            $f();
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('err', $e->getMessage());
        }
        return ($to ?: back())->with('ok', $ok);
    }

    protected function store_files($request, string $key, $model): void
    {
        foreach ((array) $request->file($key) as $f) {
            if (!$f) continue;
            \App\Models\Attachment::create(['attachable_type' => get_class($model), 'attachable_id' => $model->id,
                'name' => $f->getClientOriginalName(), 'path' => $f->store('attachments', 'public'), 'user_id' => auth()->id()]);
        }
    }
}
