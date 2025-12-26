import Banner from '@/components/banner';
import Footer from '@/components/footer';
import ProductCard from '@/components/product-card';
import Header from '@/components/header-home';
import { login } from '@/routes';
import { type SharedData } from '@/types';
import { Head, usePage, router } from '@inertiajs/react';
import { toast, Toaster } from "sonner"
import { Dialog, Transition, DialogPanel, TransitionChild } from '@headlessui/react';
import { Fragment, useState } from 'react';
import { formatPrice } from '@/lib/utils';
import { type Product } from '@/types';

export default function Home({
    canRegister = true,
    products = [],
    cartTotalQuantity = 0,
}: {
    canRegister?: boolean;
    products?: Product[];
    cartTotalQuantity: number;
}) {

    const { auth } = usePage<SharedData>().props;
    const [isOpen, setIsOpen] = useState(false);
    const [selectedProduct, setSelectedProduct] = useState<Product | null>(null);
    const [quantity, setQuantity] = useState(1);

    const availableStock = selectedProduct
        ? selectedProduct.stock_quantity - selectedProduct.already_in_cart
        : 0
    ;

    const handleAddToCartClick = (product: Product) => {
        if (!auth.user) { router.visit(login()); return; }
        setSelectedProduct(product);
        setQuantity(1);
        setIsOpen(true);
    };

    const confirmAddToCart = () => {
        if (!selectedProduct) return;
        router.post('/cart', {
            product_id: selectedProduct.id,
            quantity: quantity
        }, {
            onSuccess: () => {
                setIsOpen(false);
                toast.success(`${quantity} x ${selectedProduct?.name} added to cart!`);
            },
            onError: () => {
                toast.error("something went wrong!");
            },
            preserveScroll: true,
        });
    };

    return (
        <>
            <Toaster position="top-center" richColors closeButton />
            <Head title="Official Store" />
            <div className="min-h-screen bg-gray-50 dark:bg-gray-900 text-[#1b1b18] dark:text-[#EDEDEC]">
                <Header auth={auth} canRegister={canRegister} cartTotalQuantity={cartTotalQuantity} />
                <main>
                    <Banner />
                    <div id="products" className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
                        <div className="flex items-center justify-between mb-8">
                            <h2 className="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Latest Arrivals</h2>
                            <span className="text-sm text-gray-500 dark:text-gray-400">{products.length} products available</span>
                        </div>

                        <div className="grid grid-cols-1 gap-y-10 gap-x-6 sm:grid-cols-2 lg:grid-cols-4 xl:gap-x-8">
                            {products.map((product) => (
                                <ProductCard
                                    key={product.id}
                                    product={product}
                                    onAddToCart={handleAddToCartClick}
                                />
                            ))}
                        </div>
                    </div>
                </main>
                <Footer />
            </div>

            <Transition show={isOpen} as={Fragment}>
                <Dialog as="div" className="relative z-50" onClose={() => setIsOpen(false)}>
                    <TransitionChild
                        as={Fragment}
                        enter="ease-out duration-300" enterFrom="opacity-0" enterTo="opacity-100"
                        leave="ease-in duration-200" leaveFrom="opacity-100" leaveTo="opacity-0"
                    >
                        <div className="fixed inset-0 bg-gray-900/75 backdrop-blur-sm transition-opacity" />
                    </TransitionChild>

                    <div className="fixed inset-0 z-10 w-screen overflow-y-auto">
                        <div className="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                            <TransitionChild
                                as={Fragment}
                                enter="ease-out duration-300" enterFrom="opacity-0 scale-95" enterTo="opacity-100 scale-100"
                                leave="ease-in duration-200" leaveFrom="opacity-100 scale-100" leaveTo="opacity-0 scale-95"
                            >
                                <DialogPanel className="relative transform overflow-hidden rounded-2xl bg-white dark:bg-gray-800 text-left shadow-2xl transition-all sm:my-8 w-full max-w-4xl border border-gray-100 dark:border-gray-700">
                                    <div className="flex flex-col md:flex-row">
                                        <div className="w-full md:w-1/2 bg-gray-50 dark:bg-gray-900 flex items-center justify-center relative min-h-[300px]">
                                            <img
                                                src={`https://placehold.co/600x600/indigo/white?text=${encodeURIComponent(selectedProduct?.name || '')}`}
                                                alt={selectedProduct?.name}
                                                className="absolute inset-0 h-full w-full object-cover"
                                            />
                                        </div>

                                        <div className="w-full md:w-1/2 p-8 flex flex-col">
                                            <div className="mb-auto">
                                                <h3 className="text-3xl font-bold text-gray-900 dark:text-white mb-4">
                                                    {selectedProduct?.name}
                                                </h3>
                                                <p className="text-4xl font-bold text-indigo-600 dark:text-indigo-400 mb-6">
                                                    {formatPrice(selectedProduct?.price || 0)}
                                                </p>
                                                <p className="text-sm text-gray-500 dark:text-gray-400">
                                                    Available stock for you: <span className="font-bold">{availableStock} units</span>
                                                </p>
                                            </div>

                                            <div className="mt-8 mb-8">
                                                <label className="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Quantity</label>
                                                <div className="flex items-center">
                                                    <div className="flex items-center border border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden">
                                                        <button
                                                            type="button"
                                                            disabled={quantity <= 1}
                                                            onClick={() => setQuantity(quantity - 1)}
                                                            className="p-3 bg-gray-50 dark:bg-gray-700 hover:bg-gray-100 disabled:opacity-30"
                                                        >
                                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19.5 12h-15" /></svg>
                                                        </button>
                                                        <div className="w-16 text-center font-semibold dark:text-white">{quantity}</div>
                                                        <button
                                                            type="button"
                                                            disabled={quantity >= availableStock}
                                                            onClick={() => setQuantity(quantity + 1)}
                                                            className="p-3 bg-gray-50 dark:bg-gray-700 hover:bg-gray-100 disabled:opacity-30"
                                                        >
                                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>

                                            <div className="mt-auto flex flex-col-reverse sm:flex-row gap-3 pt-6 border-t dark:border-gray-700">
                                                <button
                                                    type="button"
                                                    className="px-6 py-3 rounded-xl border dark:text-white"
                                                    onClick={() => setIsOpen(false)}
                                                >
                                                    Cancel
                                                </button>

                                                <button
                                                    type="button"
                                                    disabled={availableStock === 0}
                                                    onClick={confirmAddToCart}
                                                    className={`flex-1 px-6 py-3 rounded-xl font-semibold text-white transition-all 
                                                        ${availableStock > 0 ? 'bg-indigo-600 hover:bg-indigo-700 shadow-lg shadow-indigo-200' : 'bg-gray-400 cursor-not-allowed'}`}
                                                >
                                                    {availableStock > 0 ? `Add ${quantity} to Cart` : 'Limit Reached'}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </DialogPanel>
                            </TransitionChild>
                        </div>
                    </div>
                </Dialog>
            </Transition>
        </>
    );
}