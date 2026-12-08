interface CartEntry {
  id: number;
  quantity: number;
  selectedSize?: string;
}

export function removeCartItem<T extends CartEntry>(cart: T[], id: number, selectedSize?: string): T[] {
  return cart.filter(item => item.id !== id || item.selectedSize !== selectedSize);
}

export function changeCartQuantity<T extends CartEntry>(cart: T[], id: number, delta: number, selectedSize?: string): T[] {
  return cart.map(item => item.id === id && item.selectedSize === selectedSize
    ? { ...item, quantity: Math.max(1, item.quantity + delta) }
    : item);
}
