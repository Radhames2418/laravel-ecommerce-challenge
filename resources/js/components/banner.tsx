export default function Banner() {
    return (
        <div className="relative bg-gray-900">
            <div className="absolute inset-0 overflow-hidden">
                <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80" alt="Shop Background" className="h-full w-full object-cover object-center opacity-40" />
            </div>
            <div className="relative max-w-7xl mx-auto py-24 px-4 sm:py-32 sm:px-6 lg:px-8 text-center">
                <h1 className="text-4xl font-extrabold tracking-tight text-white sm:text-5xl lg:text-6xl">SUPER SUMMER SALE</h1>
                <p className="mt-6 text-xl text-gray-300 max-w-3xl mx-auto">Discover our new collection with up to 50% off. Premium quality, incredible prices.</p>
                <div className="mt-10">
                    <a href="#products" className="inline-block bg-white border border-transparent rounded-md py-3 px-8 text-base font-medium text-gray-900 hover:bg-gray-100 transition">Shop Now</a>
                </div>
            </div>
        </div>
    );
}