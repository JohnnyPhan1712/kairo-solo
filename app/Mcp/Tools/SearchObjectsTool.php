<?php

namespace App\Mcp\Tools;

use App\Models\Page;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('search_objects')]
#[Description('Find projects, people and pages by name to get their ids (tasks: use search_tasks). People are the user and those sharing a project with them; pages are in the user\'s projects and My tasks.')]
#[IsReadOnly]
class SearchObjectsTool extends KairoTool
{
    const LIMIT = 20;

    public function handle(Request $request): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['query' => 'required|string|min:1|max:100', 'types' => 'nullable|array', 'types.*' => 'in:projects,people,pages']);
        $want = fn (string $type) => ! ($in['types'] ?? null) || in_array($type, $in['types'], true);
        $like = '%'.addcslashes(trim($in['query']), '\\%_').'%'; // thoát \ % _ như SearchController
        $ids = $user->projects()->pluck('projects.id');
        $out = [];

        if ($want('projects')) { // như SearchController
            $out['projects'] = $user->projects()->where('projects.name', 'like', $like)->orderByRaw('projects.archived_at IS NOT NULL')->orderBy('projects.name')
                ->limit(self::LIMIT)->get(['projects.id', 'projects.name', 'projects.archived_at'])
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'archived' => (bool) $p->archived_at, 'role' => $p->pivot->role])->all();
        }
        if ($want('people')) { // cùng phạm vi App\Support\People::of: mình và người chung dự án
            $out['people'] = User::query()
                ->where(fn ($w) => $w->whereKey($user->id)->orWhereHas('memberships', fn ($m) => $m->whereIn('project_id', $ids)))
                ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->orderBy('name')->limit(self::LIMIT)->get(['id', 'name', 'email'])->toArray();
        }
        if ($want('pages')) { // page trong dự án của mình hoặc My tasks của mình; biên bản họp xem ở Meetings
            $out['pages'] = Page::where(fn ($w) => $w->whereIn('project_id', $ids)->orWhere('user_id', $user->id))
                ->whereDoesntHave('meeting')->where('title', 'like', $like)->with('project:id,name')->latest('updated_at')->limit(self::LIMIT)->get()
                ->map(fn (Page $p) => ['id' => $p->id, 'title' => $p->title, 'place' => $p->project?->only('id', 'name') ?? 'My tasks', 'updated_at' => $p->updated_at?->toIso8601String()])->all();
        }

        return Response::structured($out);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Words in the name, title or email')->required(),
            'types' => $schema->array()->items($schema->string()->enum(['projects', 'people', 'pages']))->description('Default: all three'),
        ];
    }
}
