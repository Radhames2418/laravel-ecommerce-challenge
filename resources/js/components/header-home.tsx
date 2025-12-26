import { dashboard, home, login, register } from '@/routes';
import { Head, Link } from '@inertiajs/react';
import Logo from './extreme-logo';

// Definimos la interfaz para las props
interface HeaderProps {
    auth: {
        user: object | null;
    };
    canRegister?: boolean;
    cartTotalQuantity?: number;
}

export default function Header({ auth, canRegister = true, cartTotalQuantity = 0 }: HeaderProps) {
    return (
        <header className="sticky top-0 z-50 w-full bg-white/80 backdrop-blur-md border-b border-gray-200 dark:bg-gray-900/80 dark:border-gray-800">
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="flex justify-between items-center h-16">
                    {/* Logo */}
                    <div className="flex-shrink-0 flex items-center">
                        <Link href={home()} className="font-bold text-2xl tracking-tighter text-indigo-600 dark:text-indigo-400">
                            <Logo />
                        </Link>
                    </div>

                    {/* Navigation */}
                    <nav className="flex items-center gap-4 ">
                        {auth.user ? (
                            <Link
                                href={dashboard()}
                                className="relative group rounded-full bg-gray-100 px-2 py-2 text-sm font-medium text-gray-900 hover:bg-gray-200 dark:bg-gray-800 dark:text-white dark:hover:bg-gray-700 transition"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" className="size-6">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                                </svg>

                                {cartTotalQuantity > 0 && (
                                    <span className="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 text-[10px] font-bold text-white shadow-sm ring-2 ring-white dark:ring-gray-900 animate-in fade-in zoom-in duration-300">
                                        {cartTotalQuantity > 99 ? '99+' : cartTotalQuantity}
                                    </span>
                                )}
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href={login()}
                                    className="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white"
                                >
                                    Log in
                                </Link>
                                {canRegister && (
                                    <Link
                                        href={register()}
                                        className="rounded-full bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500 transition"
                                    >
                                        Register
                                    </Link>
                                )}
                            </>
                        )}
                    </nav>
                </div>
            </div>
        </header>
    );
}