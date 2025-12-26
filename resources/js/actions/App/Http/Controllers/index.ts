import HomeController from './HomeController'
import ShoppingCartController from './ShoppingCartController'
import CartController from './CartController'
import OrderController from './OrderController'
import Settings from './Settings'

const Controllers = {
    HomeController: Object.assign(HomeController, HomeController),
    ShoppingCartController: Object.assign(ShoppingCartController, ShoppingCartController),
    CartController: Object.assign(CartController, CartController),
    OrderController: Object.assign(OrderController, OrderController),
    Settings: Object.assign(Settings, Settings),
}

export default Controllers