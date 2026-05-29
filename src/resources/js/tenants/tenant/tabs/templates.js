// resources/js/tenants/tenant/tabs/templates.js
// Tab module for: resources/views/tenant/Back/tabs/tenant/templates.blade.php

export default async function ({ $alpine, root, axios, Swal, tenant }) {
  // ──────────────────────────────────────────────────────────────
  // Starter content (shown before API defaults arrive)
  // ──────────────────────────────────────────────────────────────
  const STARTER = '<!-- Write your HTML here -->\n';

  // ──────────────────────────────────────────────────────────────
  // Mock Data for Preview  (based on real product API shape)
  // ──────────────────────────────────────────────────────────────

  // ── Two real-shaped base products ────────────────────────────
  const mockProduct1 = {
    product_id: 5288,
    product_name: 'Lギアマグネット(小) LのPOPスタンド',
    product_cd: 'FHA_00073',
    chirashi_id: 0,
    chirashi_thumbnail: null,
    del_flag: false,
    supplier_supplier_id: 3,
    inventory: 1000,
    shipping_days: 3,
    lots: 5,
    material: '',
    description: 'A4サイズPOP掲示用',
    note: '',
    default_price: 890,
    default_price_max_day: 0,
    tax_percentage: 0,
    is_public: true,
    can_order: true,
    can_dl: false,
    size: 'H470×W300',
    rental_lead_time: null,
    pricing_rules: null,
    prices: [{ product_price_id: 428, price: '890.00', max_day: 0, price_type: 'sale', sort_order: 0 }],
    sizes: [{ product_has_size_id: 417, size: 'H470×W300' }],
    status: {
      product_status_id: 1,
      product_status: '販売中',
      type: { PUBLIC: true, ORDERABLE: true, DOWNLOADABLE: false },
    },
    product_categories: {
      pcs_id: 418,
      category_id_1: 43,
      category1: {
        category_id: 43,
        category_cd: 'HAN3003',
        category_name: 'スタンド',
        parent_category_name: '販促備品',
      },
      category2: null,
      store_groups: [{ pcs_id: 1118, store_group: { store_group_id: 1, group_name: 'フジ' } }],
    },
    supplier: {
      supplier_id: 3,
      supplier_name: '京屋',
      billing_closing_day: 20,
    },
    images: [
      {
        product_image_id: 421,
        display_order: 1,
        image: {
          image_id: 4973,
          image_filename: '73.jpg',
          thumbnail_path: 'dummy.svg',
          main_img: 'dummy.svg',
        },
      },
    ],
    depts: [
      {
        dept_products_id: 1952,
        product_id: 5288,
        dept_id: 1,
        dept: { dept_id: 1, dept_cd: '1001', dept_name: '農産' },
      },
      {
        dept_products_id: 1953,
        product_id: 5288,
        dept_id: 2,
        dept: { dept_id: 2, dept_cd: '1002', dept_name: '畜産' },
      },
      {
        dept_products_id: 1954,
        product_id: 5288,
        dept_id: 3,
        dept: { dept_id: 3, dept_cd: '1003', dept_name: '水産' },
      },
      {
        dept_products_id: 1958,
        product_id: 5288,
        dept_id: 8,
        dept: { dept_id: 8, dept_cd: '2002', dept_name: 'デイリー' },
      },
      {
        dept_products_id: 1964,
        product_id: 5288,
        dept_id: 14,
        dept: { dept_id: 14, dept_cd: '3001', dept_name: '営業サポート' },
      },
    ],
    tenant_define: { product_tenant_define_id: 418, product_product_id: 5288 },
    papers: [],
    reservations: [],
    cart: null,
    added: false,
    loading: false,
    '0_price': 890,
  };

  const mockProduct2 = {
    product_id: 5289,
    product_name: 'POPケース C1号',
    product_cd: 'FHA_00125',
    chirashi_id: 0,
    chirashi_thumbnail: null,
    del_flag: false,
    supplier_supplier_id: 3,
    inventory: 1000,
    shipping_days: 3,
    lots: 50,
    material: 'POPケース',
    description: 'C/PF業態 C1号(A6横)',
    note: '',
    default_price: 220,
    default_price_max_day: 0,
    tax_percentage: 0,
    is_public: true,
    can_order: true,
    can_dl: false,
    size: 'A6 105×148mm(0.4mm)',
    rental_lead_time: null,
    pricing_rules: null,
    prices: [{ product_price_id: 429, price: '220.00', max_day: 0, price_type: 'sale', sort_order: 0 }],
    sizes: [{ product_has_size_id: 418, size: 'A6 105×148mm(0.4mm)' }],
    status: {
      product_status_id: 1,
      product_status: '販売中',
      type: { PUBLIC: true, ORDERABLE: true, DOWNLOADABLE: false },
    },
    product_categories: {
      pcs_id: 419,
      category_id_1: 42,
      category1: {
        category_id: 42,
        category_cd: 'HAN3002',
        category_name: 'カードケース',
        parent_category_name: '販促備品',
      },
      category2: null,
      store_groups: [{ pcs_id: 1119, store_group: { store_group_id: 1, group_name: 'フジ' } }],
    },
    supplier: {
      supplier_id: 3,
      supplier_name: '京屋',
      billing_closing_day: 20,
    },
    images: [
      {
        product_image_id: 422,
        display_order: 1,
        image: {
          image_id: 4974,
          image_filename: '125.jpg',
          thumbnail_path: 'dummy.svg',
          main_img: 'dummy.svg',
        },
      },
    ],
    depts: [
      {
        dept_products_id: 1972,
        product_id: 5289,
        dept_id: 11,
        dept: { dept_id: 11, dept_cd: '2005', dept_name: '衣料' },
      },
      {
        dept_products_id: 1973,
        product_id: 5289,
        dept_id: 12,
        dept: { dept_id: 12, dept_cd: '2006', dept_name: '住居余暇' },
      },
    ],
    tenant_define: { product_tenant_define_id: 419, product_product_id: 5289 },
    papers: [],
    reservations: [],
    cart: null,
    added: false,
    loading: false,
    '0_price': 220,
  };

  // Two additional list/grid variants (same shape, different names)
  const mockProduct3 = {
    ...mockProduct1,
    product_id: 5290,
    product_name: 'L型POPスタンド(大)',
    product_cd: 'FHA_00088',
    description: 'A3サイズPOP掲示用',
    default_price: 1200,
    size: 'H600×W420',
    prices: [{ product_price_id: 430, price: '1200.00', max_day: 0, price_type: 'sale', sort_order: 0 }],
    added: false,
    loading: false,
    cart: null,
    '0_price': 1200,
  };

  const mockProduct4 = {
    ...mockProduct2,
    product_id: 5291,
    product_name: 'テーブルPOPベース A5',
    product_cd: 'FHA_00201',
    description: 'テーブル用POP台紙ベース',
    default_price: 540,
    size: 'A5 148×210mm',
    prices: [{ product_price_id: 431, price: '540.00', max_day: 0, price_type: 'sale', sort_order: 0 }],
    added: false,
    loading: false,
    cart: null,
    '0_price': 540,
  };

  // ── Cart item ──────────────────────────────────────────────────
  const mockCartItem = {
    cart_id: 201,
    quantity: 3,
    item_1: '2026-05-01',
    item_2: '2026-05-10',
    product: mockProduct1,
    tenant_define: { item_1: '2026-05-01', item_2: '2026-05-10' },
  };

  const mockCartItem2 = {
    cart_id: 202,
    quantity: 5,
    item_1: '2026-05-01',
    item_2: '2026-05-10',
    product: mockProduct2,
    tenant_define: { item_1: '2026-05-01', item_2: '2026-05-10' },
  };

  // ── Rental products (used by order / request_form) ───────────
  const mockRentalProduct1 = {
    product_id: 8452,
    product_name: '子供発泡スリムハンガー',
    product_cd: '313548-0001',
    chirashi_id: 0,
    chirashi_thumbnail: null,
    del_flag: false,
    supplier_supplier_id: 4,
    inventory: 1,
    shipping_days: 0,
    lots: 1,
    material: '',
    description: '',
    note: '',
    billing_closing_day: 20,
    rental_lead_time: '7日固定',
    pricing_rules: null,
    default_price: null,
    default_price_max_day: null,
    tax_percentage: 0,
    is_public: true,
    can_order: true,
    can_dl: false,
    size: '肩幅320mm',
    rental_rule: { name: '7日固定', ranges: [{ min: 1, max: null, days: 7 }], id: '種別1' },
    prices: [
      { product_price_id: 8862, price: '0.20', max_day: 1, price_type: 'daily', sort_order: 0 },
      { product_price_id: 8863, price: '6.00', max_day: 30, price_type: 'monthly', sort_order: 1 },
    ],
    sizes: [{ product_has_size_id: 6344, size: '肩幅320mm' }],
    status: {
      product_status_id: 1,
      product_status: '販売中',
      type: { PUBLIC: true, ORDERABLE: true, DOWNLOADABLE: false },
    },
    product_categories: {
      pcs_id: 7946,
      category_id_1: 37,
      category1: {
        category_id: 37,
        category_cd: 'HAN2014',
        category_name: 'ハンガー',
        parent_category_name: 'レンタル什器',
      },
      category2: null,
      store_groups: [
        { pcs_id: 21394, store_group: { store_group_id: 1, group_name: 'フジ' } },
        { pcs_id: 21395, store_group: { store_group_id: 2, group_name: 'MV' } },
        { pcs_id: 21396, store_group: { store_group_id: 3, group_name: 'マルナカ' } },
        { pcs_id: 21397, store_group: { store_group_id: 4, group_name: 'ザ・ビッグ' } },
      ],
    },
    supplier: { supplier_id: 4, supplier_key: 'S_0000004', supplier_name: '大洋工芸', billing_closing_day: 20 },
    images: [
      {
        product_image_id: 2554,
        display_order: 1,
        image: {
          image_id: 7106,
          image_filename: '313548-0001.jpg',
          thumbnail_path: 'dummy.svg',
          main_img: 'dummy.svg',
        },
      },
    ],
    depts: [
      {
        dept_products_id: 50208,
        product_id: 8452,
        dept_id: 1,
        dept: { dept_id: 1, dept_cd: '1001', dept_name: '農産' },
      },
      {
        dept_products_id: 50209,
        product_id: 8452,
        dept_id: 2,
        dept: { dept_id: 2, dept_cd: '1002', dept_name: '畜産' },
      },
      {
        dept_products_id: 50210,
        product_id: 8452,
        dept_id: 3,
        dept: { dept_id: 3, dept_cd: '1003', dept_name: '水産' },
      },
      {
        dept_products_id: 50211,
        product_id: 8452,
        dept_id: 4,
        dept: { dept_id: 4, dept_cd: '1004', dept_name: '寿司' },
      },
      {
        dept_products_id: 50212,
        product_id: 8452,
        dept_id: 5,
        dept: { dept_id: 5, dept_cd: '1005', dept_name: 'デリカ' },
      },
      {
        dept_products_id: 50213,
        product_id: 8452,
        dept_id: 6,
        dept: { dept_id: 6, dept_cd: '1006', dept_name: '焼き立てパン' },
      },
    ],
    tenant_define: { product_tenant_define_id: 7946, product_product_id: 8452, item_1: '320' },
    papers: [],
    reservations: [],
    '1_price': 0.2,
    '30_price': 6,
  };

  const mockRentalProduct2 = {
    product_id: 8776,
    product_name: '婦人透明ハンガー',
    product_cd: '313548-0325',
    chirashi_id: 0,
    chirashi_thumbnail: null,
    del_flag: false,
    supplier_supplier_id: 4,
    inventory: 1,
    shipping_days: 0,
    lots: 1,
    material: '',
    description: '',
    note: '',
    billing_closing_day: 20,
    rental_lead_time: '7日固定',
    pricing_rules: null,
    default_price: null,
    default_price_max_day: null,
    tax_percentage: 0,
    is_public: true,
    can_order: true,
    can_dl: false,
    size: 'w380/8t',
    rental_rule: { name: '7日固定', ranges: [{ min: 1, max: null, days: 7 }], id: '種別1' },
    prices: [
      { product_price_id: 9431, price: '0.30', max_day: 1, price_type: 'daily', sort_order: 0 },
      { product_price_id: 9432, price: '9.00', max_day: 30, price_type: 'monthly', sort_order: 1 },
    ],
    sizes: [{ product_has_size_id: 6665, size: 'w380/8t' }],
    status: {
      product_status_id: 1,
      product_status: '販売中',
      type: { PUBLIC: true, ORDERABLE: true, DOWNLOADABLE: false },
    },
    product_categories: {
      pcs_id: 8270,
      category_id_1: 37,
      category1: {
        category_id: 37,
        category_cd: 'HAN2014',
        category_name: 'ハンガー',
        parent_category_name: 'レンタル什器',
      },
      category2: null,
      store_groups: [
        { pcs_id: 22690, store_group: { store_group_id: 1, group_name: 'フジ' } },
        { pcs_id: 22691, store_group: { store_group_id: 2, group_name: 'MV' } },
        { pcs_id: 22692, store_group: { store_group_id: 3, group_name: 'マルナカ' } },
        { pcs_id: 22693, store_group: { store_group_id: 4, group_name: 'ザ・ビッグ' } },
      ],
    },
    supplier: { supplier_id: 4, supplier_key: 'S_0000004', supplier_name: '大洋工芸', billing_closing_day: 20 },
    images: [
      {
        product_image_id: 2878,
        display_order: 1,
        image: {
          image_id: 7430,
          image_filename: '313548-0325.jpg',
          thumbnail_path: 'dummy.svg',
          main_img: 'dummy.svg',
        },
      },
    ],
    depts: [
      {
        dept_products_id: 52152,
        product_id: 8776,
        dept_id: 1,
        dept: { dept_id: 1, dept_cd: '1001', dept_name: '農産' },
      },
      {
        dept_products_id: 52153,
        product_id: 8776,
        dept_id: 2,
        dept: { dept_id: 2, dept_cd: '1002', dept_name: '畜産' },
      },
      {
        dept_products_id: 52154,
        product_id: 8776,
        dept_id: 3,
        dept: { dept_id: 3, dept_cd: '1003', dept_name: '水産' },
      },
      {
        dept_products_id: 52155,
        product_id: 8776,
        dept_id: 4,
        dept: { dept_id: 4, dept_cd: '1004', dept_name: '寿司' },
      },
      {
        dept_products_id: 52156,
        product_id: 8776,
        dept_id: 5,
        dept: { dept_id: 5, dept_cd: '1005', dept_name: 'デリカ' },
      },
      {
        dept_products_id: 52157,
        product_id: 8776,
        dept_id: 6,
        dept: { dept_id: 6, dept_cd: '1006', dept_name: '焼き立てパン' },
      },
    ],
    tenant_define: { product_tenant_define_id: 8270, product_product_id: 8776, item_1: '38' },
    papers: [],
    reservations: [],
    '1_price': 0.3,
    '30_price': 9,
  };

  // ── Shared store (マックスバリュ上郡南店) ──────────────────────
  const mockStore = {
    store_id: 105,
    store_cd: '03793',
    store_name: 'マックスバリュ上郡南店',
    store_official_name: 'マックスバリュ上郡南店',
    postal_code: '678-1232',
    address: '竹田2347番地',
    phone_no: '0791-52-6310',
    store_delivery_price: 0,
    store_group_store_group_id: 2,
    prefecture: { prefecture_id: 76, prefecture_name: '兵庫県' },
    city: { city_id: 3551, city_name: '赤穂郡上郡町' },
    store_area: { store_area_id: 7, store_area_name: '兵庫6' },
    tenant_define: { store_client_define_id: 97, store_store_id: 105 },
    posting_areas: [],
  };

  // ── Order (used by invoice / cart_detail) — real ORD-2026-00461
  const mockOrder = {
    order_id: 182,
    order_no: 'ORD-2026-00461',
    order_date: '2026-04-24 11:42:19',
    created_at: '2026-04-24 11:42:19',
    updated_at: '2026-04-24 11:46:50',
    title: 'カートからの発注',
    will_do_posting: false,
    store_total_unit: 2,
    total_cost: '15.00',
    total_product_cost: '15.00',
    total_tax: '0.00',
    total_estimate_cost: '15.00',
    estimate_product_cost: '15.00',
    estimate_delivery_cost: '0.00',
    estimate_posting_cost: '0.00',
    estimate_printing_cost: '0.00',
    delivery_cost: '0.00',
    posting_cost: '0.00',
    printing_cost: '0.00',
    data_register_end_date: '2026-05-01',
    first_time_approval_date: '2026-04-24',
    final_approval_date: '2026-05-08',
    remarks: 'fsdfsd',
    over_budget: true,
    limit_budget: false,
    product_main_category_id: 3,
    filtered_amount: 15,
    delivery_time: null,
    expense_category: null,
    tax: { tax_id: 1, tax_name: '消費税', tax_percentage: 0 },
    user: { id: 125, login_id: 'stcr_03793', user_name: 'マックスバリュ上郡南店 スタッフ', tenant_id: 1 },
    tenant_define: {
      order_tenant_define_id: 182,
      order_order_id: 182,
      item_1: 'fdsfsd',
      item_2: 'fdsfd',
    },
    main_category: {
      id: 3,
      name: 'レンタル什器',
      code: 'REN01',
      workflow: {
        id: 11,
        name: '定番商品_レンタル',
        workflows_type: 'teiban_shouhin',
        steps: [
          { id: 117, position: 1, name: '店長承認', permission_type: 'store_manager', step_type: 'approval' },
          { id: 118, position: 2, name: '本部承認', permission_type: 'hq_manager', step_type: 'approval' },
          { id: 119, position: 3, name: '業者確認', permission_type: 'supplier', step_type: 'approval' },
        ],
      },
    },
    order_has_status: [
      {
        order_status_id: 732,
        order_order_id: 182,
        created_at: '2026-04-24 11:46:50',
        status: { status_id: 11, status: '受付完了', status_type: '定番商品' },
      },
    ],
    order_has_stores: [
      {
        order_store_id: 363,
        order_order_id: 182,
        store_store_id: 105,
        address: '竹田2347番地',
        store_delivery: false,
        store: mockStore,
      },
    ],
    order_has_stores_delivery: [
      {
        order_store_id: 364,
        order_order_id: 182,
        store_store_id: 105,
        address: '竹田2347番地',
        store_delivery: true,
        store: mockStore,
      },
    ],
    products: [
      {
        product_order_id: 290,
        order_order_id: 182,
        product_product_id: 8452,
        delivery_date: '2026-04-24',
        quantity: 1,
        price: '0.20',
        product_name: '子供発泡スリムハンガー',
        product_cd: '313548-0001',
        size: '肩幅320mm',
        lots: 1,
        category_name: 'ハンガー',
        parent_category_name: 'レンタル什器',
        supplier_confirmed: true,
        hq_confirmed: true,
        deliver_confirmed: false,
        store_manager_confirmed: true,
        rejected: false,
        status_name: '可',
        confirmed_delivery_date: '2026-04-24',
        rental_fee: { days: 7, base_price: 1.4, total_with_tax: 1.4 },
        supplier: { supplier_id: 44, supplier_name: '大洋工芸姫路営業所', supplier_key: 'S_0000044' },
        supplier_supplier_id: 44,
        supplier_name: '大洋工芸姫路営業所',
        defined: {
          order_has_product_define_id: 290,
          item_1: '2026-05-20',
          item_2: '2026-05-28',
          item_3: '2026-05-03',
          item_4: '2026-05-04',
          item_5: '2026-05-19',
          item_6: '2026-05-18',
        },
        status: { status: '受付完了', status_type: '定番商品' },
        product: mockRentalProduct1,
      },
      {
        product_order_id: 291,
        order_order_id: 182,
        product_product_id: 8776,
        delivery_date: '2026-04-24',
        quantity: 1,
        price: '0.30',
        product_name: '婦人透明ハンガー',
        product_cd: '313548-0325',
        size: 'w380/8t',
        lots: 1,
        category_name: 'ハンガー',
        parent_category_name: 'レンタル什器',
        supplier_confirmed: true,
        hq_confirmed: true,
        deliver_confirmed: false,
        store_manager_confirmed: true,
        rejected: false,
        status_name: '可',
        confirmed_delivery_date: '2026-04-24',
        rental_fee: { days: 7, base_price: 2.1, total_with_tax: 2.1 },
        supplier: { supplier_id: 45, supplier_name: '大洋工芸岡山営業所', supplier_key: 'S_0000045' },
        supplier_supplier_id: 45,
        supplier_name: '大洋工芸岡山営業所',
        defined: {
          order_has_product_define_id: 291,
          item_1: '2026-05-12',
          item_2: '2026-05-22',
          item_3: '2026-05-03',
          item_4: '2026-05-04',
          item_5: '2026-05-11',
          item_6: '2026-05-10',
        },
        status: { status: '受付完了', status_type: '定番商品' },
        product: mockRentalProduct2,
      },
    ],
    invoices: [
      {
        invoice_order_id: 290,
        order_order_id: 182,
        invoice_invoice_id: 1441,
        product_product_id: 8452,
        billing_date: '2026-05-01',
        billing_target_month: '2026-05',
        billing_closing_day: 20,
        billing_rule_label: '当月1日',
        accounting_date: '2026-05-01',
        accounting_target_month: '2026-05',
        accounting_rule_label: '当月1日計上',
        is_delivered: false,
        invoice: {
          invoice_id: 1441,
          invoice_cd: 'INV_01428',
          supplier_supplier_id: 44,
          supplier: { supplier_id: 44, supplier_name: '大洋工芸姫路営業所', supplier_key: 'S_0000044' },
        },
      },
      {
        invoice_order_id: 291,
        order_order_id: 182,
        invoice_invoice_id: 1442,
        product_product_id: 8776,
        billing_date: '2026-05-01',
        billing_target_month: '2026-05',
        billing_closing_day: 20,
        billing_rule_label: '当月1日',
        accounting_date: '2026-05-01',
        accounting_target_month: '2026-05',
        accounting_rule_label: '当月1日計上',
        is_delivered: false,
        invoice: {
          invoice_id: 1442,
          invoice_cd: 'INV_01429',
          supplier_supplier_id: 45,
          supplier: { supplier_id: 45, supplier_name: '大洋工芸岡山営業所', supplier_key: 'S_0000045' },
        },
      },
    ],
    approval_users: [
      {
        order_approve_id: 549,
        order_order_id: 182,
        store_store_id: 105,
        user_id: 1100,
        status_name: '可',
        supplier_supplier_id: 45,
        created_at: '2026-04-24 11:46:50',
        remarks: null,
        workflow_steps_id: 119,
        hq_confirmed: false,
        store_manager_confirmed: false,
        workflow_step: { id: 119, position: 3, name: '業者確認', permission_type: 'supplier' },
        store: mockStore,
        user: { id: 1100, login_id: 'vnds_0012', user_name: '大洋工芸岡山営業所', tenant_id: 1 },
      },
      {
        order_approve_id: 548,
        order_order_id: 182,
        store_store_id: 105,
        user_id: 1099,
        status_name: '可',
        supplier_supplier_id: 44,
        created_at: '2026-04-24 11:46:15',
        remarks: null,
        workflow_steps_id: 119,
        hq_confirmed: false,
        store_manager_confirmed: false,
        workflow_step: { id: 119, position: 3, name: '業者確認', permission_type: 'supplier' },
        store: mockStore,
        user: { id: 1099, login_id: 'vnds_0011', user_name: '大洋工芸姫路営業所', tenant_id: 1 },
      },
      {
        order_approve_id: 547,
        order_order_id: 182,
        store_store_id: 105,
        user_id: 20,
        status_name: '承認',
        supplier_supplier_id: 0,
        created_at: '2026-04-24 11:45:14',
        remarks: null,
        workflow_steps_id: 118,
        hq_confirmed: true,
        store_manager_confirmed: false,
        workflow_step: { id: 118, position: 2, name: '本部承認', permission_type: 'hq_manager' },
        store: mockStore,
        user: { id: 20, login_id: 'prm_0001', user_name: '販売企画・マーケティング部', tenant_id: 1 },
      },
      {
        order_approve_id: 546,
        order_order_id: 182,
        store_store_id: 105,
        user_id: 568,
        status_name: '承認',
        supplier_supplier_id: 0,
        created_at: '2026-04-24 11:44:22',
        remarks: null,
        workflow_steps_id: 117,
        hq_confirmed: false,
        store_manager_confirmed: true,
        workflow_step: { id: 117, position: 1, name: '店長承認', permission_type: 'store_manager' },
        store: mockStore,
        user: { id: 568, login_id: 'stmg_03793', user_name: 'マックスバリュ上郡南店 店長', tenant_id: 1 },
      },
      {
        order_approve_id: 545,
        order_order_id: 182,
        store_store_id: 105,
        user_id: 125,
        status_name: '発注',
        supplier_supplier_id: 0,
        created_at: '2026-04-24 11:42:20',
        remarks: 'fsdfsd',
        workflow_steps_id: 117,
        hq_confirmed: false,
        store_manager_confirmed: false,
        workflow_step: { id: 117, position: 1, name: '店長承認', permission_type: 'store_manager' },
        store: mockStore,
        user: { id: 125, login_id: 'stcr_03793', user_name: 'マックスバリュ上郡南店 スタッフ', tenant_id: 1 },
      },
    ],
    approve_histories: [
      {
        order_approve_history_id: 546,
        created_at: '2026-04-24 11:42:20',
        status_name: '承認',
        remarks: 'fsdfsd',
        user: { id: 125, login_id: 'stcr_03793', user_name: 'マックスバリュ上郡南店 スタッフ' },
      },
      {
        order_approve_history_id: 547,
        created_at: '2026-04-24 11:44:22',
        status_name: '承認',
        remarks: null,
        user: { id: 568, login_id: 'stmg_03793', user_name: 'マックスバリュ上郡南店 店長' },
      },
      {
        order_approve_history_id: 548,
        created_at: '2026-04-24 11:45:14',
        status_name: '承認',
        remarks: null,
        user: { id: 20, login_id: 'prm_0001', user_name: '販売企画・マーケティング部' },
      },
      {
        order_approve_history_id: 549,
        created_at: '2026-04-24 11:46:15',
        status_name: '可',
        remarks: null,
        user: { id: 1099, login_id: 'vnds_0011', user_name: '大洋工芸姫路営業所' },
      },
      {
        order_approve_history_id: 550,
        created_at: '2026-04-24 11:46:50',
        status_name: '可',
        remarks: null,
        user: { id: 1100, login_id: 'vnds_0012', user_name: '大洋工芸岡山営業所' },
      },
    ],
    posting_areas: [],
  };

  const MOCK_DATA = {
    // List/Grid context — 4 products matching real API shape
    products: [
      { ...mockProduct1, added: false, loading: false },
      { ...mockProduct2, added: true, loading: false },
      { ...mockProduct3, added: false, loading: false },
      { ...mockProduct4, added: false, loading: false },
    ],

    // Detail context — product detail modal (always open in preview)
    detail: {
      selectedProduct: mockProduct1,
      allImages: [
        { path: 'dummy.svg', type: 'product' },
        { path: 'dummy.svg', type: 'product' },
      ],
      isDetailOpen: true,
      detailForm: { quantity: 1, item_1: '', item_2: '' },
      imageNonce: Date.now(),
      previewImageIndex: 0,
      loadingImage: false,
      detailLoading: false,
      isProductInCart: false,
      productQuantityInCart: 0,
      safeDepts: mockProduct1.depts,
      uniqueDepts: mockProduct1.depts,
    },

    // Cart Detail context (grouped by category)
    cartDetail: {
      category: {
        name: '販促備品',
        products: [mockCartItem, mockCartItem2],
      },
    },

    // Cart Modal context (single item)
    cartModal: {
      item: mockCartItem,
    },

    // Invoice context
    invoice: {
      order: mockOrder,
    },

    // Global lookups (window.store_groups / window.depts)
    globals: {
      store_groups: { 1: 'フジ' },
      depts: {
        1: '農産',
        2: '畜産',
        3: '水産',
        8: 'デイリー',
        11: '衣料',
        12: '住居余暇',
        14: '営業サポート',
      },
    },
  };

  /** Real JS object for Alpine (functions + nested data). Inline x-data strings break easily and confuse Alpine's parser. */
  const assignPreviewScope = (editorType) => {
    if (!window.store_groups) window.store_groups = MOCK_DATA.globals.store_groups;
    if (!window.depts) window.depts = MOCK_DATA.globals.depts;

    switch (editorType) {
      case 'list':
      case 'grid':
        window.__templatePreviewScope = {
          products: MOCK_DATA.products,
          cartCount: 3,
          store_groups: MOCK_DATA.globals.store_groups,
          depts: MOCK_DATA.globals.depts,
        };
        return;

      case 'detail': {
        const rentalCalculationResult = {
          calculated: {
            lead_time_days: 2,
            params: {
              allowed_weekdays: ['月', '火', '水'],
              desired_start_date: '2025-01-15T00:00:00.000Z',
            },
            mv_shortest_delivery: '2025-01-10T00:00:00.000Z',
            mv_earliest_start: '2025-01-12T00:00:00.000Z',
            estimated_delivery: '2025-01-14T00:00:00.000Z',
            rental_fee: {
              tier: { price: 5000, max_day: 3 },
              days: 3,
              base_price: 12000,
              total_with_tax: 13200,
            },
          },
        };
        window.__templatePreviewScope = {
          selectedProduct: MOCK_DATA.detail.selectedProduct,
          allImages: MOCK_DATA.detail.allImages,
          isDetailOpen: MOCK_DATA.detail.isDetailOpen,
          detailForm: { ...MOCK_DATA.detail.detailForm },
          imageNonce: MOCK_DATA.detail.imageNonce,
          previewImageIndex: 0,
          loadingImage: false,
          isEnlargedModalOpen: false,
          zoomLevel: 1,
          detailLoading: false,
          isProductInCart: false,
          productQuantityInCart: 0,
          isAddingToCart: false,
          rentalCalculationLoading: false,
          rentalCalculationResult,
          safeDepts: MOCK_DATA.detail.safeDepts,
          uniqueDepts: MOCK_DATA.detail.uniqueDepts,
          TenantLang: { product: {} },
          closeProductDetail() {
            this.isDetailOpen = false;
          },
          handleRentalDetailEscape() {
            this.isDetailOpen = false;
          },
          calculateRental() { },
          isRentalAdminManualCalculate() {
            return false;
          },
          userCanPreviewRentalProductDetail() {
            return true;
          },
          openEnlarged() {
            this.isEnlargedModalOpen = true;
          },
          closeEnlarged() {
            this.isEnlargedModalOpen = false;
          },
          selectPreview(i) {
            this.previewImageIndex = i;
          },
          adjustDetailQuantity() { },
          debounce(fn, _ms) {
            if (typeof fn === 'function') fn();
          },
          zoom(d) {
            this.zoomLevel = Math.min(3, Math.max(0.5, Number(this.zoomLevel || 1) + Number(d)));
          },
          detailFormMinStartAfterShortestDelivery() {
            return null;
          },
          detailFormMinReturnDate() {
            return '';
          },
          addDetailToCart() { },
          fmtCurrency(n) {
            return window.fmtCurrency(n, true);
          },
        };
        return;
      }

      case 'cart_detail':
        window.__templatePreviewScope = {
          category: MOCK_DATA.cartDetail.category,
          productsBySupplier: [],
          bulkDeliveryDate: null,
        };
        return;

      case 'cart_modal':
        window.__templatePreviewScope = {
          item: JSON.parse(JSON.stringify(MOCK_DATA.cartModal.item)),
          bulkDeliveryDate: null,
        };
        return;

      case 'invoice':
        // Defining the adapter function globally so the template's x-data="invoicePage(...)" works.
        // We ignore the arguments (which are mostly nulls from sanitization) and return our mock.
        window.invoicePage = function (ign1, ign2, ign3, ign4, ign5) {
          const o = MOCK_DATA.invoice.order;
          const inv = o.invoices?.[0]?.invoice || { invoice_cd: 'INV-MOCK' };

          return {
            order: o,
            user: { login_id: 'current_user_id' },
            order_user: o.user,
            tenant: 'Fuji Tenant',
            invoice: inv,
            customFields: { item_mock: 'Value' },
            validationCode: '123456789',
            renderBarcode() {
              /* no-op or mock svg injection */
            },
            fmt(d) {
              return d ? d.split(' ')[0] : '-';
            },
            num(n) {
              return Number(n || 0).toLocaleString();
            },
            yen(n) {
              return Number(n || 0).toLocaleString('ja-JP', { style: 'currency', currency: 'JPY' });
            },
            prefCityLabel(s) {
              return (s?.prefecture?.prefecture_name || '') + ' / ' + (s?.city?.city_name || '');
            },
            imageUrl(img) {
              return '/tenant/dummy.svg';
            },
          };
        };
        window.__templatePreviewScope = {};
        return;

      case 'request_form': {
        // Real rental order products from ORD-2026-00461
        const mockRfProducts = [
          {
            product_order_id: 290,
            order_order_id: 182,
            product_product_id: 8452,
            delivery_date: '2026-04-24',
            quantity: 1,
            price: '0.20',
            product_name: '子供発泡スリムハンガー',
            product_cd: '313548-0001',
            size: '肩幅320mm',
            lots: 1,
            category_name: 'ハンガー',
            parent_category_name: 'レンタル什器',
            supplier_confirmed: true,
            hq_confirmed: true,
            deliver_confirmed: false,
            store_manager_confirmed: true,
            rejected: false,
            status_name: '可',
            confirmed_delivery_date: '2026-04-24',
            rental_fee: { days: 7, base_price: 1.4, total_with_tax: 1.4 },
            supplier: { supplier_id: 44, supplier_name: '大洋工芸姫路営業所', supplier_key: 'S_0000044' },
            supplier_supplier_id: 44,
            supplier_name: '大洋工芸姫路営業所',
            defined: {
              order_has_product_define_id: 290,
              item_1: '2026-05-20',
              item_2: '2026-05-28',
              item_3: '2026-05-03',
              item_4: '2026-05-04',
              item_5: '2026-05-19',
              item_6: '2026-05-18',
            },
            status: { status: '受付完了', status_type: '定番商品' },
            product: mockRentalProduct1,
          },
          {
            product_order_id: 291,
            order_order_id: 182,
            product_product_id: 8776,
            delivery_date: '2026-04-24',
            quantity: 1,
            price: '0.30',
            product_name: '婦人透明ハンガー',
            product_cd: '313548-0325',
            size: 'w380/8t',
            lots: 1,
            category_name: 'ハンガー',
            parent_category_name: 'レンタル什器',
            supplier_confirmed: true,
            hq_confirmed: true,
            deliver_confirmed: false,
            store_manager_confirmed: true,
            rejected: false,
            status_name: '可',
            confirmed_delivery_date: '2026-04-24',
            rental_fee: { days: 7, base_price: 2.1, total_with_tax: 2.1 },
            supplier: { supplier_id: 45, supplier_name: '大洋工芸岡山営業所', supplier_key: 'S_0000045' },
            supplier_supplier_id: 45,
            supplier_name: '大洋工芸岡山営業所',
            defined: {
              order_has_product_define_id: 291,
              item_1: '2026-05-12',
              item_2: '2026-05-22',
              item_3: '2026-05-03',
              item_4: '2026-05-04',
              item_5: '2026-05-11',
              item_6: '2026-05-10',
            },
            status: { status: '受付完了', status_type: '定番商品' },
            product: mockRentalProduct2,
          },
        ];

        // Build productsBySupplier from mock products (same logic as template's inline script)
        const supplierGroups = {};
        mockRfProducts.forEach((product) => {
          const supplierId = product.product?.supplier?.supplier_id || 'unknown';
          const supplierName = product.product?.supplier?.supplier_name || '-';
          const supplierKey = `${supplierId}_${supplierName}`;
          if (!supplierGroups[supplierKey]) {
            supplierGroups[supplierKey] = {
              supplier_key: supplierKey,
              supplier_id: supplierId,
              supplier_cd: product.product?.supplier?.supplier_key || '-',
              supplier_name: supplierName,
              products: [],
              totalQuantity: 0,
              totalAmount: 0,
            };
          }
          supplierGroups[supplierKey].products.push(product);
          supplierGroups[supplierKey].totalQuantity += product.quantity || 0;
          supplierGroups[supplierKey].totalAmount += product.rental_fee?.total_with_tax || 0;
        });
        const mockProductsBySupplier = Object.values(supplierGroups);

        // Reuse the real mockOrder for the request form (already built above with real ORD-2026-00461 data)
        const mockRfOrder = { ...mockOrder, products: mockRfProducts };

        // Mock request form data for preview.
        // NOTE: The template may contain an inline <script> that redefines requestFormPage().
        // That script is stripped from the preview HTML, so this mock function is always used.
        window.requestFormPage = function (order, current_user, current_tenant, encToken, barVal) {
          const o = mockRfOrder;
          return {
            order: o,
            user: current_user || { login_id: 'stcr_03793', user_name: 'マックスバリュ上郡南店 スタッフ' },
            order_user: o.user,
            tenant: current_tenant || 'プレビューテナント',
            customFields: {},
            validationCode: barVal || encToken || 'PREVIEW123456',
            productsBySupplier: mockProductsBySupplier,
            init() { },
            renderBarcode() {
              /* no-op in preview */
            },
            renderAllBarcodes() {
              /* no-op in preview */
            },
            getRentalAmount(p) {
              return p.rental_fee?.total_with_tax || 0;
            },
            fmt(d) {
              if (!d) return '';
              const str = String(d).split(' ')[0];
              return str || '';
            },
            num(n) {
              return Number(n ?? 0).toLocaleString();
            },
            yen(n) {
              return Number(n ?? 0).toLocaleString('ja-JP', { style: 'currency', currency: 'JPY' });
            },
            prefCityLabel(store) {
              if (!store) return '—';
              const pref = store.prefecture?.prefecture_name || '';
              const city = store.city?.city_name || '';
              return [pref, city].filter(Boolean).join(' / ') || '—';
            },
            imageUrl(img) {
              return '/tenant/404.jpg';
            },
          };
        };
        window.__templatePreviewScope = {};
        return;
      }

      default:
        window.__templatePreviewScope = {};
    }
  };

  // ──────────────────────────────────────────────────────────────
  // Utils
  // ──────────────────────────────────────────────────────────────
  const z2 = (n) => String(n).padStart(2, '0');
  const nowStamp = () => {
    const d = new Date();
    return `${d.getFullYear()}-${z2(d.getMonth() + 1)}-${z2(d.getDate())} ${z2(d.getHours())}:${z2(d.getMinutes())}`;
  };
  const ensureStr = (v) => (v == null ? '' : String(v));

  const contentKeyFor = (editor) => {
    switch (editor) {
      case 'list':
        return 'listLayoutContent';
      case 'grid':
        return 'gridLayoutContent';
      case 'detail':
        return 'detailLayoutContent';
      case 'cart_detail':
        return 'CartDetailLayoutContent';
      case 'invoice':
        return 'InvoiceLayoutContent';
      case 'request_form':
        return 'RequestFormLayoutContent';
      case 'cart_modal':
        return 'CartModalLayout';
      default:
        return 'listLayoutContent';
    }
  };

  // ──────────────────────────────────────────────────────────────
  // Endpoints
  // ──────────────────────────────────────────────────────────────
  const base = `/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}`;
  const listEndpoint = () => `${base}/templates`;
  const showEndpoint = (name) => `${base}/template/show/${encodeURIComponent(name)}?name=${encodeURIComponent(name)}`;
  const saveEndpoint = () => `${base}/template`;
  const deleteEndpoint = (name) => `${base}/template/delete/${encodeURIComponent(name)}`;

  // ──────────────────────────────────────────────────────────────
  // Local state (source of truth; we mirror into Alpine)
  // ──────────────────────────────────────────────────────────────
  const state = {
    ui: { mode: 'list', editor_dirty: false, lastSavedAt: '', preview_enabled: true },

    // list/filters
    q: '',
    sort: 'name',
    dir: 'asc',
    pageSize: 25,
    page: 1,
    total: 0,
    start: 0,
    end: 0,
    rows: [],
    paged: [],

    // editor
    editingName: null,
    name: '',
    nameError: '',
    currentEditor: 'list',
    editorContent: STARTER,
    editorError: '',
    saving: false,

    // defaults fetched from API (used for "Create")
    defaults: {
      list: STARTER,
      grid: STARTER,
      detail: STARTER,
      cart_detail: STARTER,
      invoice: STARTER,
      request_form: STARTER,
      cart_modal: STARTER,
    },

    // record
    templateRecord: {
      name: '',
      listLayoutContent: STARTER,
      gridLayoutContent: STARTER,
      detailLayoutContent: STARTER,
      CartDetailLayoutContent: STARTER,
      InvoiceLayoutContent: STARTER,
      RequestFormLayoutContent: STARTER,
      CartModalLayout: STARTER,
    },

    // CodeMirror
    _cm: null, // unused now (fallback to plain textarea)
    _snapshot: '',
  };

  // ──────────────────────────────────────────────────────────────
  // Safe CodeMirror helpers (minimal, compatible bundle)
  // ──────────────────────────────────────────────────────────────
  function buildExtensions() {
    const exts = [];
    if (window.basicSetup) exts.push(window.basicSetup);
    if (typeof window.codemirror_html === 'function') exts.push(window.codemirror_html());
    if (window.cobalt2) exts.push(window.cobalt2);
    return exts;
  }

  function cmDestroy() {
    // no-op: we now use plain textarea bound via x-model
    state._cm = null;
  }

  function cmMount() {
    // no-op: preview/editor now use plain textarea
    return;
  }

  function cmSetDoc(text = '') {
    // keep state/editorContent in sync for any callers
    state.editorContent = text;
    state.ui.editor_dirty = true;
    syncToAlpine();
  }

  // ──────────────────────────────────────────────────────────────
  // Prefill helpers
  // ──────────────────────────────────────────────────────────────
  function prefillFromDefaults() {
    const d = state.defaults || {};
    state.templateRecord = {
      name: '',
      listLayoutContent: ensureStr(d.list) || STARTER,
      gridLayoutContent: ensureStr(d.grid) || STARTER,
      detailLayoutContent: ensureStr(d.detail) || STARTER,
      CartDetailLayoutContent: ensureStr(d.cart_detail) || STARTER,
      InvoiceLayoutContent: ensureStr(d.invoice) || STARTER,
      RequestFormLayoutContent: ensureStr(d.request_form) || STARTER,
      CartModalLayout: ensureStr(d.cart_modal) || STARTER,
    };
    const key = contentKeyFor(state.currentEditor);
    state.editorContent = ensureStr(state.templateRecord[key]) || STARTER;
  }

  // ──────────────────────────────────────────────────────────────
  // Alpine sync (mirror state + expose handlers)
  // ──────────────────────────────────────────────────────────────
  const syncToAlpine = () => {
    // list bindings
    $alpine.q = state.q;
    $alpine.sort = state.sort;
    $alpine.dir = state.dir;
    $alpine.pageSize = state.pageSize;
    $alpine.page = state.page;
    $alpine.total = state.total;
    $alpine.start = state.start;
    $alpine.end = state.end;
    $alpine.paged = state.paged;
    $alpine.loading = $alpine.loading ?? false;

    // editor bindings
    $alpine.ui = $alpine.ui || {};
    $alpine.ui.mode = state.ui.mode;
    $alpine.ui.editor_dirty = state.ui.editor_dirty;
    $alpine.ui.preview_enabled = state.ui.preview_enabled;

    $alpine.name = state.name;
    $alpine.nameError = state.nameError;
    $alpine.currentEditor = state.currentEditor;
    $alpine.editorContent = state.editorContent;
    $alpine.editorError = state.editorError;
    $alpine.saving = state.saving;

    // Preview generation
    const rawHtml = state.editorContent || '';
    if (!state.ui.preview_enabled) {
      $alpine.previewHtml = `
        <div class="flex h-[420px] w-full items-center justify-center rounded-lg border border-dashed border-gray-300 bg-white text-center">
          <div class="max-w-sm p-6">
            <div class="mx-auto mb-2 grid h-10 w-10 place-items-center rounded-full bg-gray-100 text-gray-600">
              <i class="fas fa-eye-slash"></i>
            </div>
            <div class="text-sm font-medium text-gray-700">Preview is OFF</div>
            <div class="mt-1 text-xs text-gray-500">エディタ操作を優先するため、プレビューを停止中です。</div>
          </div>
        </div>
      `;

      // handlers (wired once)
      $alpine.resetPage = resetPage;
      $alpine.editTemplate = editTemplate;
      $alpine.deleteTemplate = deleteTemplate;
      $alpine.submitManualTemplates = submitManualTemplates;
      $alpine.setEditor = setEditor;
      $alpine.resetEditorForm = resetEditorForm;
      $alpine.toCreate = toCreate;
      $alpine.exitEdit = exitEdit;
      return;
    }
    // Enhanced sanitization: hide server-side directives
    // IMPORTANT: Keep Alpine directives in preview (so it renders),
    // but neutralize Blade {{ }} inside Alpine expressions so it doesn't break JS.
    let sanitizedHtml = rawHtml
      // 0) Strip <script> blocks entirely so inline factory functions inside templates
      //    (e.g. requestFormPage in request_form_template.blade.php) do not override
      //    the mock functions set up by assignPreviewScope().
      .replace(/<script[\s\S]*?<\/script>/gi, '<!-- script stripped for preview -->')
      // Detail (and other) modals use x-teleport="body", which moves markup out of this pane and leaves Live Preview empty.
      // Step 1: strip the x-teleport attribute so the <template> stays in-pane.
      // Step 2: ONLY convert the root <template> to <div> when it has NO Alpine directives.
      //   We check the ENTIRE attribute string — not just the first attr — because
      //   <template :key="..." x-for="..."> has ':key' before 'x-for', and a
      //   lookahead anchored at the start would miss the later x-for.
      //   Any attr starting with  x-  :  @  indicates an Alpine-owned <template>.
      .replace(/\s+x-teleport\s*=\s*["'][^"']*["']/gi, '')
      .replace(/^(\s*)<template([^>]*)>/m, (match, indent, attrs) => {
        // Keep as <template> if it has any Alpine directive anywhere in the attrs
        if (/[\s](?:x-|:|@)/.test(attrs)) return match;
        return `${indent}<div${attrs}>`;
      })
      .replace(/<\/template>(\s*)$/m, '</div>$1') // matching closing </template> -> </div>
      .replace(/no-image\.png/g, 'dummy.svg') // Replace hardcoded no-image.png with working SVG
      .replace(/\{\{--[\s\S]*?--\}\}/g, '') // Remove Blade comments (safe for inside tags)
      .replace(/@vite\s*\(.*?\)/g, '<!-- @vite -->')
      .replace(/@if\s*\(.*?\)/g, '<!-- @if -->')
      .replace(/@elseif\s*\(.*?\)/g, '<!-- @elseif -->')
      .replace(/@else/g, '<!-- @else -->')
      .replace(/@endif/g, '<!-- @endif -->')
      .replace(/@foreach\s*\(.*?\)/g, '<!-- @foreach -->')
      .replace(/@endforeach/g, '<!-- @endforeach -->')
      .replace(/@for\s*\(.*?\)/g, '<!-- @for -->')
      .replace(/@endfor/g, '<!-- @endfor -->')
      .replace(/@while\s*\(.*?\)/g, '<!-- @while -->')
      .replace(/@endwhile/g, '<!-- @endwhile -->')
      .replace(/@unless\s*\(.*?\)/g, '<!-- @unless -->')
      .replace(/@endunless/g, '<!-- @endunless -->')
      .replace(/@has_any_permission\s*\(.*?\)/g, '<!-- @permission -->') // Catch has_any_permission([...])
      .replace(/@has_permission\s*\(.*?\)/g, '<!-- @permission -->')
      .replace(/@hasanyrole\s*\(.*?\)/g, '<!-- @role -->')
      .replace(/@hasrole\s*\(.*?\)/g, '<!-- @role -->')
      .replace(/@endhas_any_permission/g, '<!-- @endpermission -->')
      .replace(/@endhas_permission/g, '<!-- @endpermission -->')
      .replace(/@endhasanyrole/g, '<!-- @endrole -->')
      .replace(/@endhasrole/g, '<!-- @endrole -->')
      .replace(/@auth/g, '<!-- @auth -->')
      .replace(/@endauth/g, '<!-- @endauth -->')
      .replace(/@guest/g, '<!-- @guest -->')
      .replace(/@endguest/g, '<!-- @endguest -->')
      .replace(/@json\s*\(.*?\)/g, '[]') // prevent json output
      // 1) Any Blade mustache or @js() used inside Alpine directive attrs must become a safe JS literal.
      //    This prevents Unexpected token ')' / isAddingToCart is not defined in preview.
      .replace(/(\s(?:x-[\w:.-]+|:[\w:.-]+|@[\w:.-]+)\s*=\s*")([^"]*)(\")/g, (m, p1, v, p3) => {
        let sanitized = String(v).replace(/{{[\s\S]*?}}/g, 'null');
        // Properly handle @js() with nested parentheses by counting depth
        let pos = 0;
        while ((pos = sanitized.indexOf('@js', pos)) !== -1) {
          const start = sanitized.indexOf('(', pos);
          if (start === -1) break;
          let depth = 1;
          let i = start + 1;
          while (i < sanitized.length && depth > 0) {
            if (sanitized[i] === '(') depth++;
            else if (sanitized[i] === ')') depth--;
            i++;
          }
          sanitized = sanitized.substring(0, pos) + 'null' + sanitized.substring(i);
          pos += 4; // length of 'null'
        }
        return p1 + sanitized + p3;
      })
      .replace(/(\s(?:x-[\w:.-]+|:[\w:.-]+|@[\w:.-]+)\s*=\s*')([^']*)(')/g, (m, p1, v, p3) => {
        let sanitized = String(v).replace(/{{[\s\S]*?}}/g, 'null');
        // Properly handle @js() with nested parentheses by counting depth
        let pos = 0;
        while ((pos = sanitized.indexOf('@js', pos)) !== -1) {
          const start = sanitized.indexOf('(', pos);
          if (start === -1) break;
          let depth = 1;
          let i = start + 1;
          while (i < sanitized.length && depth > 0) {
            if (sanitized[i] === '(') depth++;
            else if (sanitized[i] === ')') depth--;
            i++;
          }
          sanitized = sanitized.substring(0, pos) + 'null' + sanitized.substring(i);
          pos += 4; // length of 'null'
        }
        return p1 + sanitized + p3;
      })
      // Now handle @js() outside of Alpine attributes
      .replace(/@js\s*\(.*?\)/g, 'null')
      // tenant_trans() in Alpine attribute context was already handled above (replaced with 'null').
      // Any remaining {{ tenant_trans('key') }} are in plain HTML text nodes — return the bare
      // key token WITHOUT quotes so it shows as a readable label (e.g. "text_002") rather than
      // the visually ugly string  'text_002'  with literal quote characters.
      .replace(/{{\.?\s*tenant_trans\(['"]([^'"]*)['"]\)\s*}}/g, (match, key) => {
        const parts = key.split('.');
        return String(parts[parts.length - 1]);
      })
      // 2) Remaining Blade mustaches (not in Alpine expressions) are removed for preview.
      .replace(/{{\s*.*?\s*}}/g, '')
      .replace(/@php[\s\S]*?@endphp/g, '<!-- @php ... @endphp -->');

    // ── DOM post-processing pass ──────────────────────────────────
    // Alpine requires <template x-for> to contain exactly ONE root element.
    // Many templates have multiple sibling elements inside x-for (e.g. multiple <tr>, <span>…).
    // We wrap them in a <div> here so Alpine stops emitting the warning and actually renders all rows.
    try {
      const _tmp = document.createElement('div');
      _tmp.innerHTML = sanitizedHtml;
      _tmp.querySelectorAll('template[x-for]').forEach((tpl) => {
        // template.content is a DocumentFragment; count direct element children
        const kids = [...tpl.content.children];
        if (kids.length > 1) {
          const wrap = document.createElement('div');
          // Move all child nodes (elements + text/whitespace) into the wrapper
          while (tpl.content.firstChild) wrap.appendChild(tpl.content.firstChild);
          tpl.content.appendChild(wrap);
        }
      });
      sanitizedHtml = _tmp.innerHTML;
    } catch (_e) {
      // If DOM manipulation fails for any reason, fall back to the string-sanitized HTML.
      console.warn('[Preview] x-for single-root pass failed:', _e);
    }

    assignPreviewScope(state.currentEditor);
    $alpine.previewHtml = `<div x-data="window.__templatePreviewScope" class="h-full w-full">${sanitizedHtml}</div>`;

    // handlers (wired once)
    $alpine.resetPage = resetPage;
    $alpine.editTemplate = editTemplate;
    $alpine.deleteTemplate = deleteTemplate;
    $alpine.submitManualTemplates = submitManualTemplates;
    $alpine.setEditor = setEditor;
    $alpine.resetEditorForm = resetEditorForm;
    $alpine.toCreate = toCreate;
    $alpine.exitEdit = exitEdit; // use this on Cancel
  };

  const resetPage = () => {
    state.page = 1;
    applyFilterSortPaginate();
  };

  // ──────────────────────────────────────────────────────────────
  // Filtering / paging
  // ──────────────────────────────────────────────────────────────
  const applyFilterSortPaginate = () => {
    const term = ensureStr(state.q).trim().toLowerCase();
    let list = state.rows.slice();
    if (term) list = list.filter((r) => ensureStr(r?.name).toLowerCase().includes(term));

    list.sort((a, b) => {
      const A = ensureStr(a?.name).toLowerCase();
      const B = ensureStr(b?.name).toLowerCase();
      const cmp = A < B ? -1 : A > B ? 1 : 0;
      return state.dir === 'asc' ? cmp : -cmp;
    });

    const total = list.length;
    const page = Math.max(1, state.page);
    const size = Math.max(1, state.pageSize);
    const start = (page - 1) * size;
    const end = Math.min(total, start + size);

    state.total = total;
    state.start = start;
    state.end = end;
    state.paged = list.slice(start, end);
    syncToAlpine();
  };

  // Keep Alpine x-models in sync
  root.addEventListener('input', (e) => {
    const xm = e.target.getAttribute('x-model') || e.target.getAttribute('x-model.debounce.250ms') || '';
    if (xm === 'q') {
      state.q = e.target.value;
      return resetPage();
    }
    if (xm === 'sort') {
      state.sort = e.target.value;
      return resetPage();
    }
    if (xm === 'dir') {
      state.dir = e.target.value === 'asc' ? 'asc' : 'desc';
      return resetPage();
    }
    if (xm === 'pageSize') {
      state.pageSize = Number(e.target.value) || 25;
      return resetPage();
    }
    if (xm === 'name') {
      state.name = e.target.value;
      state.ui.editor_dirty = true;
      validateName();
      return syncToAlpine();
    }
  });

  // ──────────────────────────────────────────────────────────────
  // API
  // ──────────────────────────────────────────────────────────────
  const loadList = async () => {
    $alpine.loading = true;
    syncToAlpine();
    try {
      const { data } = await axios.get(listEndpoint());
      const payload = data?.data || {};

      // store defaults for Create
      state.defaults = {
        list: payload.default_list,
        grid: payload.default_grid,
        detail: payload.default_detail,
        cart_detail: payload.default_detail_cart,
        invoice: payload.default_invoice_layout,
        request_form: payload.default_request_form_layout,
        cart_modal: payload.default_cart_modal_layout,
      };

      // list rows
      const listRaw = payload?.list ?? payload ?? [];
      const rows = Array.isArray(listRaw)
        ? listRaw
        : Object.entries(listRaw).map(([nm, v]) => ({ name: nm, ...(v || {}) }));
      state.rows = rows.map((r) => ({ name: ensureStr(r?.name ?? r) }));

      // If already creating, ensure editor shows the (possibly new) defaults
      if (state.ui.mode === 'edit' && !state.editingName) {
        prefillFromDefaults();
        if (state._cm) cmSetDoc(state.editorContent);
      }
    } catch (e) {
      console.error('[templates] list failed', e);
      state.rows = [];
    } finally {
      $alpine.loading = false;
      applyFilterSortPaginate();
    }
  };

  const loadOne = async (name) => {
    try {
      const { data } = await axios.get(showEndpoint(name));
      const src = data?.data || {};
      state.templateRecord = {
        name: ensureStr(name),
        listLayoutContent: ensureStr(src.default_list) || STARTER,
        gridLayoutContent: ensureStr(src.default_grid) || STARTER,
        detailLayoutContent: ensureStr(src.default_detail) || STARTER,
        CartDetailLayoutContent: ensureStr(src.default_detail_cart) || STARTER,
        InvoiceLayoutContent: ensureStr(src.default_invoice_layout) || STARTER,
        RequestFormLayoutContent: ensureStr(src.default_request_form_layout) || STARTER,
        CartModalLayout: ensureStr(src.default_cart_modal_layout) || STARTER,
      };
    } catch (e) {
      console.error('[templates] load one failed', e);
      state.templateRecord = {
        name: ensureStr(name),
        listLayoutContent: STARTER,
        gridLayoutContent: STARTER,
        detailLayoutContent: STARTER,
        CartDetailLayoutContent: STARTER,
        InvoiceLayoutContent: STARTER,
        RequestFormLayoutContent: STARTER,
        CartModalLayout: STARTER,
      };
    }
  };

  const createOrUpdate = async (payload) => {
    if (state.editingName) {
      return axios.put(saveEndpoint(), payload);
    }
    return axios.post(saveEndpoint(), payload);
  };
  const deleteOne = async (name) => axios.delete(deleteEndpoint(name));

  // ──────────────────────────────────────────────────────────────
  // Editor/form helpers
  // ──────────────────────────────────────────────────────────────
  const setEditor = (name) => {
    // IMPORTANT: Sync Alpine's editorContent back to state first!
    // The textarea uses x-model which updates $alpine.editorContent, not state.editorContent
    state.editorContent = $alpine.editorContent || state.editorContent;

    // Save current editor content before switching
    const currentKey = contentKeyFor(state.currentEditor);
    if (state._cm) {
      state.templateRecord[currentKey] = state._cm.state.doc.toString();
    } else {
      state.templateRecord[currentKey] = state.editorContent;
    }

    // Switch to new editor
    state.currentEditor = name;
    const key = contentKeyFor(name);
    state.editorContent = ensureStr(state.templateRecord[key]) || STARTER;
    cmSetDoc(state.editorContent);
    syncToAlpine();
  };

  const resetEditorForm = () => {
    state.editingName = null;
    state.name = '';
    state.nameError = '';
    state.currentEditor = 'list';
    prefillFromDefaults(); // ← use API defaults instead of STARTER-only
    state.editorError = '';
    state.ui.editor_dirty = false;
    if (state._cm) cmSetDoc(state.editorContent || STARTER);
    syncToAlpine();
  };

  const validateName = () => {
    const val = ensureStr(state.name).trim();
    state.nameError = val ? '' : window.langs('lang.label_2463b42f');
    return !state.nameError;
  };

  const takeSnapshot = () => JSON.stringify({ name: state.name, templateRecord: state.templateRecord });

  // ──────────────────────────────────────────────────────────────
  // Actions (Create / Edit / Delete / Save)
  // ──────────────────────────────────────────────────────────────
  const toCreate = async () => {
    state.ui.mode = 'edit';
    $alpine.ui.mode = 'edit';

    // If defaults not loaded yet, fetch them now
    if (!state.defaults || !state.defaults.list) {
      try {
        await loadList();
      } catch { }
    }

    resetEditorForm(); // now pulls from defaults

    // Wait for x-if to render the editor node, then mount + focus
    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        cmMount();
        cmSetDoc(state.editorContent);
        state._cm?.focus();
      });
    });
    syncToAlpine();
  };

  const exitEdit = () => {
    cmDestroy();
    state.ui.editor_dirty = false;
    state.ui.mode = 'list';
    $alpine.ui.mode = 'list';
    syncToAlpine();
  };

  const editTemplate = async (name) => {
    state.ui.mode = 'edit';
    state.editingName = name;
    $alpine.ui.mode = 'edit';
    syncToAlpine();

    resetEditorForm(); // reset then hydrate
    await loadOne(name);

    state.name = ensureStr(name);
    const key = contentKeyFor(state.currentEditor);
    state.editorContent = ensureStr(state.templateRecord[key]) || STARTER;

    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        cmMount();
        cmSetDoc(state.editorContent);
        state._cm?.focus();
      });
    });

    state._snapshot = takeSnapshot();
    state.ui.editor_dirty = false;
    syncToAlpine();
  };

  const deleteTemplate = async (name) => {
    if (!name) return;
    const res = await Swal?.fire({
      icon: 'warning',
      title: window.langs('lang.label_8303abbe'),
      html: `「<strong>${name}</strong>」を削除しますか？<br>この操作は元に戻せません。`,
      showCancelButton: true,
      confirmButtonText: window.langs('lang.label_ac196b19'),
      cancelButtonText: window.langs('lang.cancel'),
      customClass: {
        confirmButton: window.Theme?.btnDanger || 'bg-red-600 text-white px-4 py-2 rounded-md',
        cancelButton: window.Theme?.btnGhost || '',
      },
      focusCancel: true,
    });
    if (!res?.isConfirmed) return;

    try {
      await deleteOne(name);
      await Swal?.fire(window.langs('lang.label_30830320'), window.langs('lang.label_bc5663bc'), 'success');
      await loadList();
    } catch (e) {
      console.error('[templates] delete failed', e);
      await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_abccc58f'), 'error');
    }
  };

  const submitManualTemplates = async () => {
    // IMPORTANT: Sync Alpine's editorContent back to state first!
    // The textarea uses x-model which updates $alpine.editorContent, not state.editorContent
    state.editorContent = $alpine.editorContent || state.editorContent;

    // flush current editor buffer into record
    const key = contentKeyFor(state.currentEditor);
    state.templateRecord[key] = state._cm ? state._cm.state.doc.toString() : state.editorContent;

    if (!validateName()) {
      state.ui.mode = 'edit';
      return syncToAlpine();
    }

    const payload = {
      name: state.name.trim(),
      list_layout: state.templateRecord.listLayoutContent,
      grid_layout: state.templateRecord.gridLayoutContent,
      detail_layout: state.templateRecord.detailLayoutContent,
      cart_detail_layout: state.templateRecord.CartDetailLayoutContent,
      invoice_layout: state.templateRecord.InvoiceLayoutContent,
      request_form_layout: state.templateRecord.RequestFormLayoutContent,
      cart_modal_layout: state.templateRecord.CartModalLayout,
    };

    state.saving = true;
    syncToAlpine();

    try {
      await createOrUpdate(payload);
      await Swal?.fire(
        state.editingName ? window.langs('lang.label_5cd7afcf') : window.langs('lang.label_0efa980a'),
        window.langs('lang.label_d2acf8a4'),
        'success',
      );

      state._snapshot = takeSnapshot();
      state.ui.editor_dirty = false;
      state.ui.lastSavedAt = nowStamp();

      exitEdit(); // destroy CM and go back to list
      await loadList(); // refresh list
    } catch (error) {
      if (error?.response?.status === 422) {
        const errs = error.response.data?.formattedErrors || error.response.data?.errors || {};
        const html = Object.values(errs)
          .map((e) => e?.message || e)
          .join('<br>');
        await Swal?.fire({ icon: 'error', title: window.langs('lang.input_error'), html });
      } else {
        console.error('[templates] save failed', error);
        await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_208ee793'), 'error');
      }
    } finally {
      state.saving = false;
      syncToAlpine();
    }
  };

  // ──────────────────────────────────────────────────────────────
  // Boot
  // ──────────────────────────────────────────────────────────────
  // If user clicked “新規登録” before module mounted:
  if ($alpine.ui?.mode === 'edit') {
    prefillFromDefaults();
    queueMicrotask(() => {
      cmMount();
      cmSetDoc(state.editorContent || STARTER);
    });
  }

  await loadList();

  // Observer: remount CM when edit pane appears; destroy when it disappears
  const mo = new MutationObserver(() => {
    const inEdit = state.ui.mode === 'edit';
    const el = root.querySelector('[x-ref="template_editor"]');
    const attached = state._cm && state._cm.dom && document.body.contains(state._cm.dom);

    if (inEdit) {
      if (el && !attached) {
        cmDestroy();
        cmMount();
        cmSetDoc(state.editorContent || STARTER);
        state._cm?.focus();
      }
    } else {
      if (attached) cmDestroy();
    }
  });
  mo.observe(root, { childList: true, subtree: true });

  syncToAlpine();
}
