const longestSide = 1600;

/** What the server accepts, with room for the rest of the form. */
const maxBytes = 1_900_000;

/**
 * Redraws a photo as a JPEG small enough to send, the right way up. The server checks and redraws
 * it again. Throws when the browser can't open the file.
 */
export async function shrinkPhoto(file: File): Promise<File> {
    const picture = await createImageBitmap(file, {
        imageOrientation: 'from-image',
    });
    const scale = Math.min(
        1,
        longestSide / Math.max(picture.width, picture.height),
    );
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(picture.width * scale));
    canvas.height = Math.max(1, Math.round(picture.height * scale));

    const context = canvas.getContext('2d');

    if (!context) {
        throw new Error('No canvas.');
    }

    // A JPEG can't be see-through, and would turn black.
    context.fillStyle = 'white';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(picture, 0, 0, canvas.width, canvas.height);
    picture.close();

    let shrunk = await toJpeg(canvas, 0.85);

    if (shrunk.size > maxBytes) {
        shrunk = await toJpeg(canvas, 0.6);
    }

    return new File([shrunk], 'photo.jpg', { type: 'image/jpeg' });
}

function toJpeg(canvas: HTMLCanvasElement, quality: number): Promise<Blob> {
    return new Promise((resolve, reject) =>
        canvas.toBlob(
            (blob) => (blob ? resolve(blob) : reject(new Error('No JPEG.'))),
            'image/jpeg',
            quality,
        ),
    );
}
