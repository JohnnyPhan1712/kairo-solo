<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\ProfileController;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('set_away')]
#[Description('Set the user\'s Out of office days, like Settings › Schedule. Only when the user asks for it directly. Send the FULL list of ranges (current ones are in get_me; leave one out to remove it, [] clears all); a new range lasts at most 90 days and must not have ended. pause: true stops notification emails while away; omitted keeps the current setting. Returns the previous list so a mistake can be put back.')]
class SetAwayTool extends KairoTool
{
    const MAX_DAYS = 90;

    public function handle(Request $request): ResponseFactory
    {
        $user = $this->user($request);
        // luật chép từ ProfileController::away
        $data = $request->validate([
            'ranges' => ['present', 'array', 'max:20'],
            'ranges.*.start' => ['required', 'date_format:Y-m-d'],
            'ranges.*.end' => ['required', 'date_format:Y-m-d', 'after_or_equal:ranges.*.start'],
            'pause' => ['sometimes', 'boolean'],
        ], ['ranges.*.end.after_or_equal' => 'The last day can’t be before the first day.']);
        // Rà soát bảo mật đợt 3: khoảng mới không quá 90 ngày, chưa kết thúc (khoảng đã có thì gửi lại nguyên được)
        $before = ProfileController::awayOf($user);
        $known = array_map(fn ($r) => $r['start'].'/'.$r['end'], $before['ranges']);
        foreach ($data['ranges'] as $i => $r) {
            $new = ! in_array($r['start'].'/'.$r['end'], $known, true);
            if ($new && ($r['end'] < now($user->timezone)->toDateString() || Carbon::parse($r['start'])->diffInDays(Carbon::parse($r['end'])) >= self::MAX_DAYS)) {
                throw ValidationException::withMessages(["ranges.$i" => 'A new away range must not have ended and lasts at most '.self::MAX_DAYS.' days.']);
            }
        }
        DB::transaction(function () use ($user, $data) {
            array_key_exists('pause', $data) && $user->update(['away_pause' => $data['pause']]);
            $user->awayRanges()->delete();
            $user->awayRanges()->createMany(array_map(fn ($r) => ['start_date' => $r['start'], 'end_date' => $r['end']], $data['ranges']));
        });

        $user->unsetRelation('awayRanges'); // $before đã nạp danh sách cũ vào người dùng của request

        return Response::structured(['away' => ProfileController::awayOf($user->fresh()), 'previous' => $before]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'ranges' => $schema->array()->items($schema->object([
                'start' => $schema->string()->description('"YYYY-MM-DD"')->required(),
                'end' => $schema->string()->description('"YYYY-MM-DD", inclusive')->required(),
            ]))->description('All away ranges')->required(),
            'pause' => $schema->boolean()->description('Pause notification emails while away; omit to keep the current setting'),
        ];
    }
}
