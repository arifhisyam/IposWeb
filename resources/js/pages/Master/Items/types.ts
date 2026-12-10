export type ItemType = 'goods' | 'service' | 'assembly' | 'non_inventory';

export const ITEM_TYPES: Record<ItemType, { label: string; badge: string }> = {
    goods: { label: 'Barang', badge: 'bg-blue-100 text-blue-700' },
    service: { label: 'Jasa', badge: 'bg-purple-100 text-purple-700' },
    assembly: { label: 'Rakitan', badge: 'bg-amber-100 text-amber-800' },
    non_inventory: { label: 'Non inventory', badge: 'bg-gray-200 text-gray-700' },
};
