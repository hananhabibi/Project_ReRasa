const BASE_URL =
  import.meta.env.VITE_API_BASE_URL || 'http://localhost/rerasa/api';

async function request(endpoint, options = {}) {
  const { method = 'GET', body, headers = {} } = options;

  const config = {
    method,
    headers: {
      'Content-Type': 'application/json',
      ...headers,
    },
  };

  if (body !== undefined) {
    config.body = typeof body === 'string' ? body : JSON.stringify(body);
  }

  const response = await fetch(`${BASE_URL}/${endpoint}`, config);
  const text = await response.text();

  let data = null;
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      data = { status: 'error', message: text };
    }
  }

  if (!response.ok) {
    const message =
      (data && data.message) ||
      `Permintaan gagal dengan status ${response.status}.`;
    const error = new Error(message);
    error.status = response.status;
    error.data = data;
    throw error;
  }

  return data;
}

// --- Endpoint Penawaran ---
export function getPenawaran() {
  return request('penawaran.php');
}

export function createPenawaran(payload) {
  return request('penawaran.php', {
    method: 'POST',
    body: payload,
  });
}

export function updatePenawaran(id, payload) {
  return request(`penawaran.php?id=${encodeURIComponent(id)}`, {
    method: 'PUT',
    body: payload,
  });
}

export function deletePenawaran(id) {
  return request(`penawaran.php?id=${encodeURIComponent(id)}`, {
    method: 'DELETE',
  });
}

// --- Endpoint Restoran ---
export function getRestoran() {
  return request('restoran.php');
}

export function createRestoran(payload) {
  return request('restoran.php', {
    method: 'POST',
    body: payload,
  });
}

export function updateRestoran(id, payload) {
  return request(`restoran.php?id=${encodeURIComponent(id)}`, {
    method: 'PUT',
    body: payload,
  });
}

export function deleteRestoran(id) {
  return request(`restoran.php?id=${encodeURIComponent(id)}`, {
    method: 'DELETE',
  });
}