import { router, usePage } from '@inertiajs/react';
import { useState, type ChangeEvent } from 'react';

export interface ItemImageData {
    id: number;
    caption: string | null;
    is_primary: boolean;
    url: string;
    thumbnail_url: string;
}

interface Props {
    itemId: number | null;
    images: ItemImageData[];
    max: number;
}

/** Gambar disimpan langsung, terpisah dari tombol Simpan pada form item. */
export default function ImagePanel({ itemId, images, max }: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [busy, setBusy] = useState(false);
    const options = { preserveScroll: true, preserveState: true, onStart: () => setBusy(true), onFinish: () => setBusy(false) };

    const upload = (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        e.target.value = '';
        if (!file || itemId === null) return;
        router.post(route('master-data.items.images.store', itemId), { image: file }, { ...options, forceFormData: true });
    };

    return (
        <section className="space-y-3 rounded-lg border bg-white p-4">
            <h2 className="font-semibold">
                Gambar ({images.length}/{max})
            </h2>
            {itemId === null ? (
                <p className="text-sm text-gray-500">Simpan item terlebih dahulu, lalu tambahkan gambar.</p>
            ) : (
                <>
                    <div className="grid grid-cols-2 gap-3">
                        {images.map((img) => (
                            <figure key={img.id} className={`rounded-md border p-2 ${img.is_primary ? 'border-blue-600' : ''}`}>
                                <a href={img.url} target="_blank" rel="noreferrer">
                                    <img
                                        src={img.thumbnail_url}
                                        alt={img.caption ?? 'Gambar item'}
                                        className="aspect-square w-full rounded object-cover"
                                    />
                                </a>
                                <figcaption className="mt-2 flex justify-between text-xs">
                                    {img.is_primary ? (
                                        <span className="font-medium text-blue-700">Utama</span>
                                    ) : (
                                        <button
                                            type="button"
                                            disabled={busy}
                                            onClick={() => router.patch(route('master-data.items.images.primary', [itemId, img.id]), {}, options)}
                                            className="text-blue-700"
                                        >
                                            Jadikan utama
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        disabled={busy}
                                        onClick={() =>
                                            confirm('Hapus gambar ini?') &&
                                            router.delete(route('master-data.items.images.destroy', [itemId, img.id]), options)
                                        }
                                        className="text-red-600"
                                    >
                                        Hapus
                                    </button>
                                </figcaption>
                            </figure>
                        ))}
                    </div>
                    {images.length < max && (
                        <label className="block cursor-pointer rounded-md border border-dashed border-gray-300 p-4 text-center text-sm text-blue-700">
                            {busy ? 'Mengunggah…' : '+ Tambah gambar'}
                            <input type="file" accept=".jpg,.jpeg,.png,.webp" className="hidden" disabled={busy} onChange={upload} />
                        </label>
                    )}
                    <p className="text-xs text-gray-500">JPG, PNG, atau WEBP. Maksimal 2 MB, minimal 100×100 piksel.</p>
                </>
            )}
            {errors.image && <p className="text-xs text-red-600">{errors.image}</p>}
        </section>
    );
}
