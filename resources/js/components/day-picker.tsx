import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** Chooses the day a screen shows. It keeps its focus while a date is typed digit by digit. */
export function DayPicker({
    id,
    today,
    date,
    onChange,
}: {
    id: string;
    today: string;
    date: string;
    onChange: (date: string) => void;
}) {
    return (
        <div>
            <Label htmlFor={id} className="sr-only">
                Day to show
            </Label>
            <Input
                id={id}
                type="date"
                max={today}
                defaultValue={date}
                onChange={(event) => {
                    const chosen = event.target.value;

                    // Typing a year passes through dates such as 0002-03-10.
                    if (chosen >= '1900-01-01' && chosen <= today) {
                        onChange(chosen);
                    }
                }}
            />
        </div>
    );
}
