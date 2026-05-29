/**
 * Tax Calculation API Test Script
 * Location: src/scripts/test_tax_calculation.js
 * 
 * This script tests various tax configurations (rounding, scope, types)
 * by calling the backend API: POST /api/backend/{tenant}/tax/calculate
 */

const TENANT = 'fuji'; // Update if needed
const BASE_URL = `http://localhost:8069/api/backend/${TENANT}/tax/calculate`;
const LOGIN_URL = `http://localhost:8069/api/backend/${TENANT}/login`;

const CREDENTIALS = {
  login_id: 'fujiadmin2620',
  password: 'Lq8NnxrH56d'
};

const testCases = [
  {
    name: "Exclusive, Ceil, Unit 1, Line Scope",
    tax: { tax_percentage: 10, tax_type: 'exclusive', rounding_mode: 'ceil', rounding_unit: 1, apply_scope: 'line' },
    items: [{ amount: 105, quantity: 1 }, { amount: 101, quantity: 1 }]
  },
  {
    name: "Exclusive, Floor, Unit 1, Line Scope",
    tax: { tax_percentage: 10, tax_type: 'exclusive', rounding_mode: 'floor', rounding_unit: 1, apply_scope: 'line' },
    items: [{ amount: 105, quantity: 1 }, { amount: 101, quantity: 1 }]
  },
  {
    name: "Exclusive, Round, Unit 1, Total Scope",
    tax: { tax_percentage: 10, tax_type: 'exclusive', rounding_mode: 'round', rounding_unit: 1, apply_scope: 'total' },
    items: [{ amount: 105, quantity: 1 }, { amount: 101, quantity: 1 }]
  },
  {
    name: "Inclusive, Ceil, Unit 10, Total Scope",
    tax: { tax_percentage: 10, tax_type: 'inclusive', rounding_mode: 'ceil', rounding_unit: 10, apply_scope: 'total' },
    items: [{ amount: 110, quantity: 1 }]
  },
  {
    name: "High Precision (Unit 0.01)",
    tax: { tax_percentage: 8, tax_type: 'exclusive', rounding_mode: 'round', rounding_unit: 0.01, apply_scope: 'line' },
    items: [{ amount: 123.45, quantity: 1 }]
  }
];

async function login() {
  console.log(`Logging in as ${CREDENTIALS.login_id}...`);
  try {
    const response = await fetch(LOGIN_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(CREDENTIALS)
    });

    if (!response.ok) {
      const errData = await response.json().catch(() => ({}));
      throw new Error(`Login Failed: ${response.status} ${errData.message || response.statusText}`);
    }

    const json = await response.json();
    const token = json.token || json.data?.token;
    if (!token) throw new Error("Token not found in response");

    console.log("Login successful! Token acquired.\n");
    return token;
  } catch (err) {
    console.error(`Login Error: ${err.message}`);
    process.exit(1);
  }
}

async function runTests() {
  const token = await login();

  console.log(`Starting Tax API tests for tenant: ${TENANT}`);
  console.log(`Target URL: ${BASE_URL}\n`);

  for (const tc of testCases) {
    try {
      const response = await fetch(BASE_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify({
          items: tc.items,
          tax: tc.tax
        })
      });

      if (!response.ok) {
        const errData = await response.json().catch(() => ({}));
        throw new Error(`HTTP Error: ${response.status} ${errData.message || response.statusText}`);
      }

      const json = await response.json();
      const data = json.data;

      console.log(`PASS: [${tc.name}]`);
      console.log(`      Base: ${data.base}, Tax: ${data.tax}, Total: ${data.total}`);
      if (data.lines && data.lines.length > 0) {
        console.log(`      Line 1 Tax: ${JSON.stringify(data.lines[0].tax)}`);
      }
    } catch (err) {
      console.error(`FAIL: [${tc.name}]`);
      console.error(`      Error: ${err.message}`);
    }
    console.log('');
  }
}

runTests();
