import { useForm } from '@inertiajs/react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/form-field';
import { NativeSelect } from '@/components/native-select';
import type { Pose } from '@/components/progress-photos';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { shrinkPhoto } from '@/lib/shrink-photo';
import { store } from '@/routes/photos';

/** Adds one photo. It is shrunk here first, because a phone's own photos are too large to send. */
export function PhotoForm({ today, poses }: { today: string; poses: Pose[] }) {
    const form = useForm<{ photo: File | null; date: string; pose: string }>({
        photo: null,
        date: today,
        pose: '',
    });
    const fileInput = useRef<HTMLInputElement>(null);
    const [shrinking, setShrinking] = useState(false);
    const busy = shrinking || form.processing;

    const submit = async (event: FormEvent) => {
        event.preventDefault();

        if (busy || !form.data.photo) {
            return;
        }

        setShrinking(true);
        const photo = await shrinkPhoto(form.data.photo).catch(() => null);
        setShrinking(false);

        if (!photo) {
            form.setError(
                'photo',
                'Your browser can’t open this photo. Choose a JPEG, PNG or WebP photo.',
            );

            return;
        }

        form.transform((data) => ({ ...data, photo }));
        form.post(store.url(), {
            preserveScroll: true,
            // The date stays, because several poses are often added for one day.
            onSuccess: () => {
                form.reset('photo', 'pose');

                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
        });
    };

    return (
        <form onSubmit={submit} className="grid gap-3">
            <FormField id="photo-file" label="Photo" error={form.errors.photo}>
                <Input
                    ref={fileInput}
                    id="photo-file"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    onChange={(event) => {
                        form.clearErrors('photo');
                        form.setData('photo', event.target.files?.[0] ?? null);
                    }}
                    className="h-11 py-2"
                    required
                />
            </FormField>
            <div className="grid gap-3 sm:grid-cols-2">
                <FormField
                    id="photo-pose"
                    label="Pose"
                    error={form.errors.pose}
                >
                    <NativeSelect
                        id="photo-pose"
                        value={form.data.pose}
                        onChange={(event) =>
                            form.setData('pose', event.target.value)
                        }
                        required
                    >
                        <option value="" disabled>
                            Choose a pose
                        </option>
                        {poses.map((pose) => (
                            <option key={pose.value} value={pose.value}>
                                {pose.label}
                            </option>
                        ))}
                    </NativeSelect>
                </FormField>
                <FormField
                    id="photo-date"
                    label="Date"
                    error={form.errors.date}
                >
                    <Input
                        id="photo-date"
                        type="date"
                        max={today}
                        value={form.data.date}
                        onChange={(event) =>
                            form.setData('date', event.target.value)
                        }
                        required
                    />
                </FormField>
            </div>
            <p className="text-sm text-muted-foreground">
                Only you can open your photos. They are stored without their
                location and camera details.
            </p>
            <Button disabled={busy}>Save photo</Button>
        </form>
    );
}
