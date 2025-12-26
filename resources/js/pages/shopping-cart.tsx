import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Trash2, Plus, Minus, ArrowRight, ShoppingBag, AlertTriangle } from 'lucide-react';
import { Dialog, Transition, DialogPanel, TransitionChild, DialogTitle } from '@headlessui/react';
import { Fragment, useState } from 'react';
import { toast } from 'sonner';
import { formatPrice } from '@/lib/utils';
import { CartItem, ShoppingCartProps } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Shopping Cart',
        href: dashboard().url,
    },
];

export default function ShoppingCart({ cartItems = [], totalOrder = 0, totalItems = 0 }: ShoppingCartProps) {
    const [itemToDelete, setItemToDelete] = useState<number | null>(null);
    const [isDeleting, setIsDeleting] = useState(false);
    const updateQuantity = (itemId: number, newQuantity: number) => {
        if (newQuantity < 1) return;
        router.patch(`/cart/${itemId}`, { 
            quantity: newQuantity 
        }, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Cart updated'); 
            },
            onError: () => toast.error('Could not update quantity')
        });
    };

    const openDeleteModal = (itemId: number) => {
        setItemToDelete(itemId);
    };

    const confirmDelete = () => {
        if (!itemToDelete) return;
        setIsDeleting(true);
        router.delete(`/cart/${itemToDelete}`, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Item removed from cart');
                setItemToDelete(null); // Cierra el modal
                setIsDeleting(false);
            },
            onError: () => {
                toast.error('Failed to remove item');
                setIsDeleting(false);
            }
        });
    };

    const handleCheckout = () => {
        router.post('/checkout', {}, {
            onSuccess: () => {
                toast.success('Order generated successfully');
            },
            onError: () => {
                toast.dismiss();
                toast.error('Something went wrong!!!.');
            }
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Shopping Cart" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <h1 className="text-3xl font-bold text-gray-900 dark:text-white mb-8">Your Cart ({totalItems} items)</h1>

                    {cartItems.length > 0 ? (
                        <div className="flex flex-col lg:flex-row gap-8">
                            
                            <div className="w-full lg:w-2/3 space-y-4">
                                {cartItems.map((item) => (
                                    <div key={item.id} className="flex flex-col sm:flex-row items-center gap-6 bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 transition-all hover:shadow-md">
                                        
                                        <div className="w-full sm:w-24 h-24 flex-shrink-0 bg-gray-100 dark:bg-gray-700 rounded-xl overflow-hidden">
                                            <img 
                                                src={`https://placehold.co/200x200/indigo/white?text=${encodeURIComponent(item.name)}`} 
                                                alt={item.name} 
                                                className="w-full h-full object-cover"
                                            />
                                        </div>

                                        <div className="flex-1 w-full text-center sm:text-left">
                                            <h3 className="text-lg font-bold text-gray-900 dark:text-white">{item.name}</h3>
                                            <p className="text-sm text-gray-500 dark:text-gray-400">Unit Price: {formatPrice(item.price)}</p>
                                            
                                            {item.stock_quantity < 5 && (
                                                <span className="inline-block mt-2 text-xs font-medium text-red-600 bg-red-100 dark:bg-red-900/30 dark:text-red-400 px-2 py-1 rounded">
                                                    Only {item.stock_quantity} left
                                                </span>
                                            )}
                                        </div>

                                        <div className="flex flex-col items-center gap-2">
                                            <div className="flex items-center border border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden">
                                                <button 
                                                    onClick={() => updateQuantity(item.id, item.quantity - 1)}
                                                    disabled={item.quantity <= 1}
                                                    className="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 disabled:opacity-50 transition"
                                                >
                                                    <Minus className="w-4 h-4 text-gray-600 dark:text-gray-300" />
                                                </button>
                                                <span className="w-10 text-center font-semibold text-gray-900 dark:text-white text-sm">
                                                    {item.quantity}
                                                </span>
                                                <button 
                                                    onClick={() => updateQuantity(item.id, item.quantity + 1)}
                                                    disabled={item.quantity >= item.stock_quantity} 
                                                    className="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 disabled:opacity-50 transition"
                                                >
                                                    <Plus className="w-4 h-4 text-gray-600 dark:text-gray-300" />
                                                </button>
                                            </div>
                                            
                                            <button 
                                                onClick={() => openDeleteModal(item.id)}
                                                className="text-xs text-red-500 hover:text-red-700 flex items-center gap-1 mt-1 transition"
                                            >
                                                <Trash2 className="w-3 h-3" /> Remove
                                            </button>
                                        </div>

                                        <div className="w-full sm:w-auto text-center sm:text-right font-bold text-lg text-indigo-600 dark:text-indigo-400">
                                            {formatPrice(item.subtotal)}
                                        </div>
                                    </div>
                                ))}
                            </div>

                            <div className="w-full lg:w-1/3">
                                <div className="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 sticky top-4">
                                    <h2 className="text-xl font-bold text-gray-900 dark:text-white mb-6">Order Summary</h2>
                                    
                                    <div className="space-y-3 mb-6">
                                        <div className="border-t border-gray-200 dark:border-gray-700 pt-3 flex justify-between font-bold text-lg text-gray-900 dark:text-white">
                                            <span>Order Total</span>
                                            <span>{formatPrice(totalOrder)}</span>
                                        </div>
                                    </div>

                                    <button 
                                        className="w-full flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-4 rounded-xl shadow-lg shadow-indigo-200 dark:shadow-none transition-all hover:scale-[1.02] active:scale-[0.98]"
                                        onClick={() => handleCheckout()}
                                    >
                                        Proceed to Checkout <ArrowRight className="w-5 h-5" />
                                    </button>

                                    <div className="mt-6 text-center">
                                        <Link href="/" className="text-sm text-gray-500 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400 transition">
                                            or Continue Shopping
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    ) : (
                        <div className="text-center py-20 bg-white dark:bg-gray-800 rounded-3xl border border-dashed border-gray-300 dark:border-gray-700">
                            <div className="mx-auto h-24 w-24 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-6">
                                <ShoppingBag className="h-10 w-10 text-gray-400" />
                            </div>
                            <h3 className="mt-2 text-xl font-medium text-gray-900 dark:text-white">Your cart is empty</h3>
                            <p className="mt-1 text-gray-500 dark:text-gray-400">Looks like you haven't added anything to your cart yet.</p>
                            <div className="mt-6">
                                <Link
                                    href="/"
                                    className="inline-flex items-center rounded-xl bg-indigo-600 px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-indigo-500 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600"
                                >
                                    Start Shopping
                                </Link>
                            </div>
                        </div>
                    )}
                </div>
            </div>

            <Transition show={itemToDelete !== null} as={Fragment}>
                <Dialog as="div" className="relative z-50" onClose={() => setItemToDelete(null)}>
                    <TransitionChild
                        as={Fragment}
                        enter="ease-out duration-300" enterFrom="opacity-0" enterTo="opacity-100"
                        leave="ease-in duration-200" leaveFrom="opacity-100" leaveTo="opacity-0"
                    >
                        <div className="fixed inset-0 bg-gray-900/75 backdrop-blur-sm transition-opacity" />
                    </TransitionChild>

                    <div className="fixed inset-0 z-10 w-screen overflow-y-auto">
                        <div className="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                            <TransitionChild
                                as={Fragment}
                                enter="ease-out duration-300" enterFrom="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                                enterTo="opacity-100 translate-y-0 sm:scale-100" leave="ease-in duration-200"
                                leaveFrom="opacity-100 translate-y-0 sm:scale-100" leaveTo="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                            >
                                <DialogPanel className="relative transform overflow-hidden rounded-2xl bg-white dark:bg-gray-800 text-left shadow-xl transition-all sm:my-8 w-full max-w-lg border border-gray-100 dark:border-gray-700">
                                    <div className="bg-white dark:bg-gray-800 px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                                        <div className="sm:flex sm:items-start">
                                            <div className="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/20 sm:mx-0 sm:h-10 sm:w-10">
                                                <AlertTriangle className="h-6 w-6 text-red-600 dark:text-red-400" aria-hidden="true" />
                                            </div>
                                            <div className="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left">
                                                <DialogTitle as="h3" className="text-lg font-semibold leading-6 text-gray-900 dark:text-white">
                                                    Remove Item
                                                </DialogTitle>
                                                <div className="mt-2">
                                                    <p className="text-sm text-gray-500 dark:text-gray-300">
                                                        Are you sure you want to remove this item from your cart? This action cannot be undone.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="bg-gray-50 dark:bg-gray-700/50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                                        <button
                                            type="button"
                                            disabled={isDeleting}
                                            className="inline-flex w-full justify-center rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-500 sm:ml-3 sm:w-auto disabled:opacity-50 transition-colors"
                                            onClick={confirmDelete}
                                        >
                                            {isDeleting ? 'Removing...' : 'Remove'}
                                        </button>
                                        <button
                                            type="button"
                                            className="mt-3 inline-flex w-full justify-center rounded-lg bg-white dark:bg-gray-800 px-3 py-2 text-sm font-semibold text-gray-900 dark:text-gray-200 shadow-sm ring-1 ring-inset ring-gray-300 dark:ring-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 sm:mt-0 sm:w-auto transition-colors"
                                            onClick={() => setItemToDelete(null)}
                                            ref={null}
                                        >
                                            Cancel
                                        </button>
                                    </div>
                                </DialogPanel>
                            </TransitionChild>
                        </div>
                    </div>
                </Dialog>
            </Transition>
        </AppLayout>
    );
}