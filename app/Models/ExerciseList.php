<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** The exercises a person can use, found by name whatever the letter case and spacing. */
class ExerciseList
{
    /**
     * @param  Collection<string, Exercise>  $byName
     */
    private function __construct(private Collection $byName) {}

    public static function for(User $user): self
    {
        // Compared here because the databases disagree on letter case outside English.
        return new self(Exercise::query()->availableTo($user)->orderBy('name')->get()
            ->toBase()->keyBy(fn (Exercise $exercise): string => Str::lower($exercise->name)));
    }

    public function find(string $name): ?Exercise
    {
        return $this->byName->get($this->key($name));
    }

    public function add(Exercise $exercise): Exercise
    {
        $this->byName->put($this->key($exercise->name), $exercise);

        return $exercise;
    }

    /** What two spellings of the same name have in common. */
    public function key(string $name): string
    {
        return Str::lower($this->tidy($name));
    }

    /** Spaces never make a name different. */
    public function tidy(string $name): string
    {
        return Str::squish($name);
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_values($this->byName->map(fn (Exercise $exercise): string => $exercise->name)->all());
    }
}
