<?php

namespace App\Models;

use App\Models\Concerns\FlushesCatalogue;
use Database\Factories\OptionSetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A set of choices a product page offers, such as the A Series hydromassage packages,
 * the faucet option or the steam generator models. Products pick a set in the admin
 * panel; each choice says which of the product's prices it uses.
 *
 * Layout "hydro" shows plain tubs and massage packages in two groups, with an intro
 * card for the packages; "list" shows the choices as one row of buttons.
 */
#[Fillable(['slug', 'name', 'display_name', 'box_title', 'layout', 'intro_title', 'intro_text', 'options', 'position'])]
class OptionSet extends Model
{
    /** @use HasFactory<OptionSetFactory> */
    use FlushesCatalogue, HasFactory;

    public const LAYOUTS = ['list' => 'One row of choices', 'hydro' => 'Plain tubs and massage packages (A Series)'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'position' => 'integer',
        ];
    }

    /**
     * The sets as the admin panel lists them: name and what each price position is for.
     *
     * @return array<string, array{name: string, prices: list<string>}>
     */
    /**
     * Turn choices from a form (price no. counted from 1, features one per line) into stored
     * choices. Choices without a name are dropped.
     *
     * @param  array<int|string, mixed>  $input
     * @return list<array{name: string, box: string|null, price: int|null, features: list<string>}>
     */
    public static function choicesFromForm(array $input): array
    {
        return collect($input)
            ->filter(fn ($option) => is_array($option) && filled($option['name'] ?? null))
            ->map(fn (array $option): array => [
                'name' => trim((string) $option['name']),
                'box' => filled($option['box'] ?? null) ? trim((string) $option['box']) : null,
                'price' => ($option['price'] ?? '') === '' || ($option['price'] ?? null) === null ? null : (int) $option['price'] - 1,
                'features' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($option['features'] ?? ''))))),
            ])
            ->values()
            ->all();
    }

    /**
     * How many products use each set.
     *
     * @return array<string, int>
     */
    public static function usage(): array
    {
        return Product::pluck('series')->flatten()->countBy()->all();
    }

    public static function forAdmin(): array
    {
        return static::orderBy('position')->get()->mapWithKeys(fn (OptionSet $set): array => [
            $set->slug => ['name' => $set->name, 'prices' => $set->priceLabels()],
        ])->all();
    }

    /**
     * What each position in a product's price list is for, e.g. ["Plain bathtub", "A1", "A2"].
     *
     * @return list<string>
     */
    public function priceLabels(): array
    {
        $labels = [];

        foreach ($this->options as $option) {
            if ($option['price'] !== null && ! isset($labels[$option['price']])) {
                $labels[$option['price']] = $option['box'] ? preg_replace('/\s+[A-Z]$/', '', $option['name']) : $option['name'];
            }
        }

        ksort($labels);

        return array_values(array_map(fn (int $position) => $labels[$position] ?? 'Price '.($position + 1), range(0, max(array_keys($labels) ?: [0]))));
    }

    /**
     * The key a choice's picture is stored under: its box label, or else its name, in the
     * form the product page script uses (lowercase, other characters as "-"), e.g. "a1".
     */
    public static function boxKey(string $label): string
    {
        return preg_replace('/[^a-z0-9]+/', '-', strtolower($label));
    }

    /**
     * Each choice with its picture key, for the option pictures on the product form.
     *
     * @return array<string, string> key => label shown to staff
     */
    public function boxes(): array
    {
        $boxes = [];

        foreach ($this->options as $option) {
            $boxes[self::boxKey($option['box'] ?: $option['name'])] = $option['box'] ? "{$option['name']} (box {$option['box']})" : $option['name'];
        }

        return $boxes;
    }

    /**
     * The set in the shape the product page script reads (window.PACKAGES):
     * [name, features] plus the price position and box label where needed.
     *
     * @return list<list<mixed>>
     */
    public function packages(): array
    {
        return array_map(function (array $option, int $index): array {
            $package = [$option['name'], array_values($option['features'])];

            if ($this->layout === 'hydro' || $option['price'] !== $index || $option['box']) {
                $package[] = $option['price'] ?? -1;
            }

            if ($option['box']) {
                $package[] = $option['box'];
            }

            return $package;
        }, $this->options, array_keys($this->options));
    }
}
