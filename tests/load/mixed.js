import http from 'k6/http';
import { check } from 'k6';
import { Counter } from 'k6/metrics';

const BASE = __ENV.BASE_URL || 'http://localhost:8090/api/v1';

const checkoutOk = new Counter('checkout_201');
const checkoutRejected = new Counter('checkout_409');
const stockInOk = new Counter('stock_in_ok');
const readsOk = new Counter('products_200');
const serverError = new Counter('server_error_5xx');
const unexpected = new Counter('unexpected_status');

const PRODUCTS = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];

export const options = {
    scenarios: {
        checkout_mixed: {
            executor: 'shared-iterations',
            vus: 10,
            iterations: 120,
            maxDuration: '3m',
            exec: 'checkoutMixed',
        },
        stock_in: {
            executor: 'shared-iterations',
            vus: 5,
            iterations: 40,
            maxDuration: '3m',
            exec: 'stockIn',
        },
        product_read: {
            executor: 'shared-iterations',
            vus: 10,
            iterations: 60,
            maxDuration: '3m',
            exec: 'productRead',
        },
    },
    thresholds: {
        server_error_5xx: ['count<1'],
        unexpected_status: ['count<1'],
        checkout_201: ['count>0'],
        stock_in_ok: ['count>0'],
        products_200: ['count>0'],
        http_req_duration: ['p(95)<2000'],
    },
};

function jsonHeaders(token) {
    return {
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
        },
    };
}

function classify(res, okStatuses) {
    if (okStatuses.includes(res.status)) {
        return;
    }
    if (res.status >= 500) {
        serverError.add(1);
    } else {
        unexpected.add(1);
    }
}

export function setup() {
    const login = (email) =>
        http.post(
            `${BASE}/login`,
            JSON.stringify({ email, password: 'password' }),
            jsonHeaders(),
        );

    const cashier = login('kasir@siven.com');
    const admin = login('admin@siven.com');

    if (cashier.status !== 200 || admin.status !== 200) {
        throw new Error(`login gagal: kasir=${cashier.status} admin=${admin.status}`);
    }

    return {
        cashier: JSON.parse(cashier.body).data.token,
        admin: JSON.parse(admin.body).data.token,
    };
}

export function checkoutMixed(data) {
    const size = 1 + Math.floor(Math.random() * 3);
    const items = [];
    const used = new Set();

    for (let i = 0; i < size; i += 1) {
        const productId = PRODUCTS[Math.floor(Math.random() * PRODUCTS.length)];
        if (used.has(productId)) {
            continue;
        }
        used.add(productId);
        items.push({ product_id: productId, quantity: 1 + Math.floor(Math.random() * 2) });
    }

    const res = http.post(
        `${BASE}/sales`,
        JSON.stringify({ items }),
        jsonHeaders(data.cashier),
    );

    if (res.status === 201) {
        checkoutOk.add(1);
    } else if (res.status === 409) {
        checkoutRejected.add(1);
    }

    check(res, {
        'checkout 201/409': (r) => r.status === 201 || r.status === 409,
        'tidak 5xx': (r) => r.status < 500,
    });

    classify(res, [201, 409]);
}

export function stockIn(data) {
    const productId = PRODUCTS[Math.floor(Math.random() * PRODUCTS.length)];
    const res = http.post(
        `${BASE}/products/${productId}/stock-in`,
        JSON.stringify({ quantity: 5, note: 'uji beban T-25' }),
        jsonHeaders(data.admin),
    );

    if (res.status === 200 || res.status === 201) {
        stockInOk.add(1);
    }

    check(res, {
        'stock-in 200/201': (r) => r.status === 200 || r.status === 201,
        'tidak 5xx': (r) => r.status < 500,
    });

    classify(res, [200, 201]);
}

export function productRead(data) {
    const res = http.get(`${BASE}/products?per_page=10`, jsonHeaders(data.cashier));

    if (res.status === 200) {
        readsOk.add(1);
    }

    check(res, {
        'products 200': (r) => r.status === 200,
        'tidak 5xx': (r) => r.status < 500,
    });

    classify(res, [200]);
}