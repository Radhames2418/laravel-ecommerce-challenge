import { formatPrice } from '@/lib/utils';
import { Product } from '@/types'; // Asegúrate de tener la interfaz definida

interface ProductCardProps {
    product: Product;
    onAddToCart: (product: Product) => void;
}

export default function ProductCard({ product, onAddToCart }: ProductCardProps) {
    return (
        <div className="group relative flex flex-col bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden hover:shadow-lg transition-shadow duration-300">
            {/* Image Container */}
            <div className="aspect-w-1 aspect-h-1 w-full overflow-hidden bg-gray-200 xl:aspect-w-7 xl:aspect-h-8 relative h-64 text-center items-center flex justify-center">
                <img 
                    src={`https://placehold.co/400x400/indigo/white?text=${encodeURIComponent(product.name)}`} 
                    alt={product.name} 
                    className="h-full w-full object-cover object-center group-hover:opacity-75 transition-opacity" 
                />

                {/* Badge: In Cart */}
                {product.already_in_cart > 0 && (
                    <span className="absolute top-2 left-2 bg-indigo-100 text-indigo-800 text-xs font-bold px-2 py-1 rounded-md border border-indigo-200">
                        In Cart: {product.already_in_cart}
                    </span>
                )}

                {/* Badge: Low Stock */}
                {product.stock_quantity <= 5 && product.stock_quantity > 0 && (
                    <span className="absolute top-2 right-2 bg-red-100 text-red-800 text-xs font-semibold px-2.5 py-0.5 rounded border border-red-400">
                        Only {product.stock_quantity} left!
                    </span>
                )}

                {/* Overlay: Out of Stock */}
                {product.stock_quantity === 0 && (
                    <div className="absolute inset-0 bg-black/40 flex items-center justify-center">
                        <span className="bg-white text-gray-900 px-3 py-1 rounded font-bold text-xs uppercase tracking-wider">
                            Out of Stock
                        </span>
                    </div>
                )}
            </div>

            {/* Content Container */}
            <div className="flex flex-1 flex-col p-4 justify-between">
                <div>
                    <h3 className="text-lg font-medium text-gray-900 dark:text-white">
                        {product.name}
                    </h3>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Premium Collection
                    </p>
                </div>

                <div className="mt-4 flex items-center justify-between">
                    <p className="text-xl font-bold text-gray-900 dark:text-white">
                        {formatPrice(product.price)}
                    </p>

                    <button
                        onClick={() => onAddToCart(product)}
                        className={`z-10 rounded-lg px-3 py-2 text-sm font-semibold text-white shadow-sm transition
                            ${product.stock_quantity > 0
                                ? 'bg-indigo-600 hover:bg-indigo-500 cursor-pointer'
                                : 'bg-gray-400 cursor-not-allowed'}`}
                        disabled={product.stock_quantity === 0}
                    >
                        {product.stock_quantity > 0 ? 'Add to Cart' : 'Sold Out'}
                    </button>
                </div>
            </div>
        </div>
    );
}