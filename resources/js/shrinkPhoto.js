const longestSide = 1600;

/**
 * Make a phone photo small enough to upload quickly. Drawing it again also
 * drops hidden details such as the place where it was taken.
 */
export async function shrinkPhoto(file) {
    const image = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const scale = Math.min(1, longestSide / Math.max(image.width, image.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(image.width * scale);
    canvas.height = Math.round(image.height * scale);

    const context = canvas.getContext('2d');
    context.fillStyle = 'white';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(image, 0, 0, canvas.width, canvas.height);
    image.close();

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.86));

    return new File([blob], 'photo.jpg', { type: 'image/jpeg' });
}
