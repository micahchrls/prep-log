import { Form } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { FormField } from '@/components/form-field';
import { NativeSelect } from '@/components/native-select';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { store } from '@/routes/exercises';

/** Adds an exercise that isn't in the list, for this person only. */
export function AddExercise({
    muscleGroups,
}: {
    /** Empty for someone tracking only, who has no muscle map. */
    muscleGroups: { value: string; label: string }[];
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="ghost" size="sm">
                    <Plus aria-hidden />
                    New exercise
                </Button>
            </DialogTrigger>
            <DialogContent aria-describedby={undefined}>
                <DialogTitle>New exercise</DialogTitle>
                <Form
                    {...store.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-3"
                >
                    {({ processing, errors }) => (
                        <>
                            <FormField
                                id="exercise-name"
                                label="Name"
                                error={errors.name}
                            >
                                <Input
                                    id="exercise-name"
                                    name="name"
                                    maxLength={80}
                                    autoComplete="off"
                                    required
                                />
                            </FormField>
                            <label className="flex min-h-11 items-center gap-3 text-sm">
                                <input
                                    type="checkbox"
                                    name="is_bodyweight"
                                    value="1"
                                    className="size-5 accent-primary"
                                />
                                I lift my body weight, as in a pull-up
                            </label>
                            {muscleGroups.length > 0 && (
                                <FormField
                                    id="exercise-group"
                                    label="Main muscle group, optional"
                                    help="For the muscle map on Body. You can change it there."
                                    error={errors.main_group}
                                >
                                    <NativeSelect
                                        id="exercise-group"
                                        name="main_group"
                                        defaultValue=""
                                    >
                                        <option value="">Not grouped</option>
                                        {muscleGroups.map((group) => (
                                            <option
                                                key={group.value}
                                                value={group.value}
                                            >
                                                {group.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                            )}
                            <Button disabled={processing}>Add exercise</Button>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
