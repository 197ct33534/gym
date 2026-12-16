<?php

namespace App\Services;

use App\Models\Food;
use App\Models\User;
use Brick\Math\BigDecimal;

class CoachReply
{
    public function __construct(private NutritionCalculator $calculator) {}

    public function render(User $user, array $c, array $result): string
    {
        $out = ["Ngày {$c['date']}"];
        if ($result['topic'] === 'unsupported') {
            return 'Mình chỉ hỗ trợ tổng quan, bữa ăn và lịch tập hôm nay. Mình không thể thay đổi nhật ký hay mục tiêu.';
        }
        if ($result['topic'] !== 'training') {
            $l = $c['logged'];
            $r = $c['remaining'];
            if (! $l) {
                $out[] = 'Chưa có bữa ăn được ghi. Hãy nhập bữa đã ăn để tính phần còn lại.';
            } else {
                $out[] = "Đã ghi {$l['kcal']} kcal và {$l['protein_g']} g đạm.".($c['estimates'] ? ' Có món AI ước tính.' : '');
                if ($r['kcal'] === null || $r['protein_g'] === null) {
                    $out[] = 'Chưa có đủ mục tiêu năng lượng và đạm.';
                } else {
                    foreach (['kcal' => 'kcal', 'protein_g' => 'g đạm'] as $key => $unit) {
                        $out[] = ($r[$key] < 0 ? 'Vượt ' : 'Còn ').abs($r[$key])." $unit so với mục tiêu.";
                    }
                    if ($result['topic'] === 'meal') {
                        $out[] = $r['kcal'] <= 0 ? 'Đã đạt hoặc vượt mục tiêu năng lượng. Hãy kiểm tra lại khẩu phần đã ghi.' : $this->meal($user, $c, $result['items']);
                    }
                }
            }
        }
        if ($result['topic'] !== 'meal') {
            $out[] = $c['plans'] ? 'Lịch hôm nay · '.implode(', ', $c['plans']) : 'Chưa có lịch tập hôm nay.';
            $out[] = 'Mục tiêu tuần · '.$c['profile']['sessions_per_week'].' buổi.';
            if (! $c['recent']) {
                $out[] = 'Chưa ghi nhận buổi tập hoàn thành trong 7 ngày qua.';
            }
            foreach ($c['recent'] as $log) {
                $out[] = "{$log['logged_on']} · {$log['sets_count']} hiệp đã tập.";
            }
            if ($c['plans']) {
                $out[] = collect($c['recent'])->contains('logged_on', $c['date']) ? 'Đã có buổi hoàn thành hôm nay. Xem lại các hiệp trước khi tập thêm.' : 'Mở Tập luyện để xem bài và ghi từng hiệp.';
            }
        }

        return implode("\n", $out);
    }

    private function meal(User $user, array $c, array $items): string
    {
        $missing = 'Chưa tìm được khẩu phần phù hợp có nguồn để đối chiếu.';
        if (! $items) {
            return $missing;
        }
        $catalog = collect($c['catalog'])->keyBy('ref');
        $foods = Food::visible($user)->with('nutrition')->whereIn('id', array_column($items, 'ref'))->get()->keyBy('id');
        $lines = [];
        $kcal = $protein = BigDecimal::zero();
        foreach ($items as $item) {
            $f = $foods->get($item['ref']);
            if (! $f || ! $catalog->has($f->id) || blank($f->source) || $catalog[$f->id]['unit'] !== $f->base_unit) {
                return $missing;
            }
            $n = $this->calculator->calculate($f->nutrition, $f->only(['base_unit']), $item['amount'], $f->base_unit);
            $kcal = $kcal->plus($n['kcal']);
            $protein = $protein->plus($n['protein_g']);
            $lines[] = "• {$f->name} · {$f->preparation} · {$item['amount']} {$f->base_unit} ({$f->source})";
        }
        if (! $kcal->isPositive() || $kcal->isGreaterThan($c['remaining']['kcal'])) {
            return $missing;
        }
        $left = BigDecimal::of($c['remaining']['protein_g'])->minus($protein);
        $lines[] = 'Tổng '.$kcal->toFloat().' kcal · '.$protein->toFloat().' g đạm.';
        $lines[] = $left->isPositive() ? 'Sau bữa này còn '.$left->toFloat().' g đạm so với mục tiêu.' : 'Sau bữa này sẽ đạt hoặc vượt mục tiêu đạm.';

        return "Gợi ý bữa ăn\n".implode("\n", $lines);
    }
}
