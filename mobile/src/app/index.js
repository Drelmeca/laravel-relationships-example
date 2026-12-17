import { useEffect, useState } from 'react';
import {
  Alert,
  FlatList,
  Image,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import Constants from 'expo-constants';
import { StatusBar } from 'expo-status-bar';
import * as ImagePicker from 'expo-image-picker';
import * as SecureStore from 'expo-secure-store';

const expoHost = Constants.expoConfig?.hostUri?.split(':')[0];
const developmentHost =
  Platform.OS === 'android' && (!expoHost || expoHost === 'localhost')
    ? '10.0.2.2'
    : expoHost || 'localhost';
const developmentApiUrl = __DEV__ ? `http://${developmentHost}:8000/api` : '';
const API_BASE_URL = (process.env.EXPO_PUBLIC_API_URL || developmentApiUrl).replace(/\/+$/, '');
const TOKEN_KEY = 'records-api-token';

function messageFromPayload(payload) {
  const firstValidationError = Object.values(payload?.errors ?? {})[0]?.[0];

  return firstValidationError || payload?.message || 'The request could not be completed.';
}

async function apiRequest(path, { method = 'GET', token, body } = {}) {
  if (!API_BASE_URL) {
    throw new Error('Set EXPO_PUBLIC_API_URL to your Laravel API URL before building the mobile app.');
  }

  const headers = { Accept: 'application/json' };
  const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  if (body && !isFormData) {
    headers['Content-Type'] = 'application/json';
  }

  const response = await fetch(`${API_BASE_URL}${path}`, {
    method,
    headers,
    body: body ? (isFormData ? body : JSON.stringify(body)) : undefined,
  });
  const responseText = await response.text();
  let payload = null;

  if (responseText) {
    try {
      payload = JSON.parse(responseText);
    } catch {
      throw new Error('The API returned an unreadable response.');
    }
  }

  if (!response.ok) {
    const error = new Error(messageFromPayload(payload));
    error.status = response.status;
    throw error;
  }

  return payload;
}

function ActionButton({ label, onPress, variant = 'primary', disabled = false }) {
  return (
    <Pressable
      accessibilityRole="button"
      disabled={disabled}
      onPress={onPress}
      style={[
        styles.button,
        variant === 'secondary' && styles.buttonSecondary,
        variant === 'danger' && styles.buttonDanger,
        disabled && styles.buttonDisabled,
      ]}
    >
      <Text style={[styles.buttonText, variant !== 'primary' && styles.buttonTextDark]}>
        {label}
      </Text>
    </Pressable>
  );
}

export default function RecordsScreen() {
  const [token, setToken] = useState(null);
  const [user, setUser] = useState(null);
  const [initializing, setInitializing] = useState(true);
  const [authMode, setAuthMode] = useState('login');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [records, setRecords] = useState([]);
  const [search, setSearch] = useState('');
  const [title, setTitle] = useState('');
  const [body, setBody] = useState('');
  const [attachment, setAttachment] = useState(null);
  const [editingRecord, setEditingRecord] = useState(null);
  const [busy, setBusy] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');

  useEffect(() => {
    let active = true;

    async function restoreSession() {
      try {
        const savedToken = await SecureStore.getItemAsync(TOKEN_KEY);

        if (savedToken) {
          const userResponse = await apiRequest('/user', { token: savedToken });
          const recordResponse = await apiRequest('/records', { token: savedToken });

          if (active) {
            setToken(savedToken);
            setUser(userResponse.user);
            setRecords(recordResponse.data);
          }
        }
      } catch (error) {
        if (error.status === 401) {
          await SecureStore.deleteItemAsync(TOKEN_KEY);
        } else if (active) {
          setErrorMessage(error.message);
        }
      } finally {
        if (active) {
          setInitializing(false);
        }
      }
    }

    restoreSession();

    return () => {
      active = false;
    };
  }, []);

  async function loadRecords(accessToken = token, query = search) {
    const result = await apiRequest(
      `/records?search=${encodeURIComponent(query.trim())}`,
      { token: accessToken },
    );

    setRecords(result.data);
  }

  async function submitAuthentication() {
    setBusy(true);
    setErrorMessage('');

    try {
      const registering = authMode === 'register';
      const payload = await apiRequest(registering ? '/register' : '/login', {
        method: 'POST',
        body: registering
          ? {
              name: name.trim(),
              email: email.trim(),
              password,
              password_confirmation: password,
            }
          : { email: email.trim(), password },
      });

      await SecureStore.setItemAsync(TOKEN_KEY, payload.token);
      setToken(payload.token);
      setUser(payload.user);
      setPassword('');
      await loadRecords(payload.token, '');
    } catch (error) {
      setErrorMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function refreshSearch() {
    setBusy(true);
    setErrorMessage('');

    try {
      await loadRecords();
    } catch (error) {
      setErrorMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function chooseAttachment() {
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsEditing: true,
      quality: 0.85,
    });

    if (!result.canceled) {
      setAttachment(result.assets[0]);
    }
  }

  function recordPayload() {
    if (!attachment) {
      return { title: title.trim(), body: body.trim() };
    }

    const formData = new FormData();
    formData.append('title', title.trim());
    formData.append('body', body.trim());

    if (Platform.OS === 'web' && attachment.file) {
      formData.append('attachment', attachment.file);
    } else {
      formData.append('attachment', {
        uri: attachment.uri,
        name: attachment.fileName || 'record-image.jpg',
        type: attachment.mimeType || 'image/jpeg',
      });
    }

    return formData;
  }

  async function saveRecord() {
    setBusy(true);
    setErrorMessage('');

    try {
      const payload = recordPayload();
      const isFormData = typeof FormData !== 'undefined' && payload instanceof FormData;

      if (editingRecord) {
        if (isFormData) {
          payload.append('_method', 'PUT');
          await apiRequest(`/records/${editingRecord.id}`, {
            method: 'POST',
            token,
            body: payload,
          });
        } else {
          await apiRequest(`/records/${editingRecord.id}`, {
            method: 'PUT',
            token,
            body: payload,
          });
        }
      } else {
        await apiRequest('/records', { method: 'POST', token, body: payload });
      }

      setTitle('');
      setBody('');
      setAttachment(null);
      setEditingRecord(null);
      await loadRecords();
    } catch (error) {
      setErrorMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  function editRecord(record) {
    setEditingRecord(record);
    setTitle(record.title);
    setBody(record.body);
    setAttachment(null);
  }

  async function deleteRecord(record) {
    setBusy(true);
    setErrorMessage('');

    try {
      await apiRequest(`/records/${record.id}`, { method: 'DELETE', token });
      await loadRecords();
    } catch (error) {
      setErrorMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  function confirmDelete(record) {
    Alert.alert('Delete record?', `“${record.title}” will be permanently deleted.`, [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Delete', style: 'destructive', onPress: () => deleteRecord(record) },
    ]);
  }

  async function signOut() {
    setBusy(true);
    setErrorMessage('');

    try {
      await apiRequest('/logout', { method: 'POST', token });
    } catch (error) {
      setErrorMessage(`Could not revoke the server token: ${error.message}`);
    } finally {
      await SecureStore.deleteItemAsync(TOKEN_KEY);
      setToken(null);
      setUser(null);
      setRecords([]);
      setBusy(false);
    }
  }

  if (initializing) {
    return (
      <SafeAreaView style={styles.centered}>
        <StatusBar style="dark" />
        <Text style={styles.muted}>Loading your account…</Text>
      </SafeAreaView>
    );
  }

  if (!user) {
    const registering = authMode === 'register';

    return (
      <SafeAreaView style={styles.safeArea}>
        <StatusBar style="dark" />
        <KeyboardAvoidingView
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
          style={styles.flex}
        >
          <ScrollView contentContainerStyle={styles.authContainer} keyboardShouldPersistTaps="handled">
            <Text style={styles.eyebrow}>RECORDS</Text>
            <Text style={styles.heading}>{registering ? 'Create account' : 'Welcome back'}</Text>
            <Text style={styles.muted}>
              {registering ? 'Sign up as a Standard User.' : 'Sign in to manage your records.'}
            </Text>

            {errorMessage ? <Text style={styles.error}>{errorMessage}</Text> : null}

            {registering ? (
              <TextInput
                autoCapitalize="words"
                onChangeText={setName}
                placeholder="Full name"
                style={styles.input}
                value={name}
              />
            ) : null}
            <TextInput
              autoCapitalize="none"
              autoComplete="email"
              keyboardType="email-address"
              onChangeText={setEmail}
              placeholder="Email"
              style={styles.input}
              value={email}
            />
            <TextInput
              autoCapitalize="none"
              onChangeText={setPassword}
              placeholder="Password"
              secureTextEntry
              style={styles.input}
              value={password}
            />
            {registering ? (
              <Text style={styles.helper}>
                Use at least 12 characters with uppercase, lowercase, a number, and a symbol.
              </Text>
            ) : null}
            <ActionButton
              disabled={busy}
              label={busy ? 'Please wait…' : registering ? 'Create account' : 'Sign in'}
              onPress={submitAuthentication}
            />
            <Pressable
              accessibilityRole="button"
              onPress={() => {
                setErrorMessage('');
                setAuthMode(registering ? 'login' : 'register');
              }}
              style={styles.textButton}
            >
              <Text style={styles.linkText}>
                {registering ? 'Already have an account? Sign in' : 'New here? Create an account'}
              </Text>
            </Pressable>
          </ScrollView>
        </KeyboardAvoidingView>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.safeArea}>
      <StatusBar style="dark" />
      <FlatList
        contentContainerStyle={styles.page}
        data={records}
        keyExtractor={(record) => String(record.id)}
        ListHeaderComponent={
          <View>
            <View style={styles.header}>
              <View>
                <Text style={styles.eyebrow}>RECORDS</Text>
                <Text style={styles.heading}>Hello, {user.name}</Text>
                <Text style={styles.role}>{user.is_admin ? 'Admin' : 'Standard User'}</Text>
              </View>
              <ActionButton label="Sign out" onPress={signOut} variant="secondary" />
            </View>

            {errorMessage ? <Text style={styles.error}>{errorMessage}</Text> : null}

            <View style={styles.card}>
              <Text style={styles.sectionHeading}>
                {editingRecord ? 'Edit record' : 'New record'}
              </Text>
              <TextInput
                onChangeText={setTitle}
                placeholder="Title"
                style={styles.input}
                value={title}
              />
              <TextInput
                multiline
                onChangeText={setBody}
                placeholder="Details"
                style={[styles.input, styles.multiline]}
                value={body}
              />
              <View style={styles.buttonRow}>
                <ActionButton label="Choose image" onPress={chooseAttachment} variant="secondary" />
                <Text numberOfLines={1} style={styles.fileName}>
                  {attachment?.fileName || (editingRecord?.attachment_url ? 'Current image kept' : 'No image')}
                </Text>
              </View>
              <View style={styles.buttonRow}>
                <ActionButton
                  disabled={busy || !title.trim() || !body.trim()}
                  label={busy ? 'Saving…' : editingRecord ? 'Save changes' : 'Add record'}
                  onPress={saveRecord}
                />
                {editingRecord ? (
                  <ActionButton
                    label="Cancel"
                    onPress={() => {
                      setEditingRecord(null);
                      setTitle('');
                      setBody('');
                      setAttachment(null);
                    }}
                    variant="secondary"
                  />
                ) : null}
              </View>
            </View>

            <View style={styles.searchSection}>
              <Text style={styles.sectionHeading}>Your records</Text>
              <View style={styles.searchRow}>
                <TextInput
                  onChangeText={setSearch}
                  onSubmitEditing={refreshSearch}
                  placeholder="Search title or details"
                  returnKeyType="search"
                  style={[styles.input, styles.searchInput]}
                  value={search}
                />
                <ActionButton disabled={busy} label="Search" onPress={refreshSearch} />
              </View>
              <Text style={styles.helper}>
                {user.is_admin ? 'Admin view: records from all users.' : 'Only you can see your records.'}
              </Text>
            </View>
          </View>
        }
        ListEmptyComponent={
          <Text style={styles.emptyState}>{busy ? 'Loading…' : 'No records found.'}</Text>
        }
        renderItem={({ item }) => (
          <View style={styles.recordCard}>
            <View style={styles.recordTop}>
              <Text style={styles.recordTitle}>{item.title}</Text>
              {user.is_admin ? <Text style={styles.owner}>By {item.user?.name}</Text> : null}
            </View>
            <Text style={styles.recordBody}>{item.body}</Text>
            {item.attachment_url ? (
              <Image source={{ uri: item.attachment_url }} style={styles.recordImage} />
            ) : null}
            <View style={styles.buttonRow}>
              <ActionButton
                label="Edit"
                onPress={() => editRecord(item)}
                variant="secondary"
              />
              <ActionButton
                label="Delete"
                onPress={() => confirmDelete(item)}
                variant="danger"
              />
            </View>
          </View>
        )}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  safeArea: { flex: 1, backgroundColor: '#f4f6fb' },
  centered: { flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: '#f4f6fb' },
  authContainer: { flexGrow: 1, justifyContent: 'center', padding: 24 },
  page: { padding: 20, paddingBottom: 48 },
  header: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 20 },
  eyebrow: { color: '#3157c8', fontSize: 12, fontWeight: '800', letterSpacing: 2 },
  heading: { color: '#17213a', fontSize: 28, fontWeight: '800', marginTop: 6 },
  muted: { color: '#68738c', fontSize: 15, marginTop: 8, marginBottom: 20 },
  role: { color: '#68738c', fontSize: 14, marginTop: 4 },
  sectionHeading: { color: '#17213a', fontSize: 18, fontWeight: '700', marginBottom: 12 },
  card: { backgroundColor: '#fff', borderRadius: 16, padding: 16, marginBottom: 24, elevation: 2 },
  input: { backgroundColor: '#f8f9fc', borderColor: '#dce1ec', borderRadius: 10, borderWidth: 1, color: '#17213a', fontSize: 16, paddingHorizontal: 14, paddingVertical: 12, marginBottom: 12 },
  multiline: { minHeight: 92, textAlignVertical: 'top' },
  button: { alignItems: 'center', backgroundColor: '#3157c8', borderRadius: 10, justifyContent: 'center', minHeight: 44, paddingHorizontal: 16, paddingVertical: 10 },
  buttonSecondary: { backgroundColor: '#e9edfa' },
  buttonDanger: { backgroundColor: '#fdebec' },
  buttonDisabled: { opacity: 0.55 },
  buttonText: { color: '#fff', fontSize: 14, fontWeight: '700' },
  buttonTextDark: { color: '#283653' },
  buttonRow: { alignItems: 'center', flexDirection: 'row', flexWrap: 'wrap', gap: 10, marginTop: 4 },
  fileName: { color: '#68738c', flex: 1, fontSize: 13 },
  searchSection: { marginBottom: 14 },
  searchRow: { alignItems: 'center', flexDirection: 'row', gap: 8 },
  searchInput: { flex: 1, marginBottom: 0 },
  helper: { color: '#68738c', fontSize: 12, lineHeight: 18, marginBottom: 12 },
  textButton: { alignSelf: 'center', padding: 14, marginTop: 10 },
  linkText: { color: '#3157c8', fontSize: 14, fontWeight: '700' },
  error: { backgroundColor: '#fff0f0', borderRadius: 8, color: '#a22626', marginBottom: 14, padding: 12 },
  recordCard: { backgroundColor: '#fff', borderRadius: 14, elevation: 1, marginBottom: 12, padding: 16 },
  recordTop: { alignItems: 'flex-start', flexDirection: 'row', justifyContent: 'space-between', gap: 8 },
  recordTitle: { color: '#17213a', flex: 1, fontSize: 17, fontWeight: '700' },
  owner: { color: '#68738c', fontSize: 12 },
  recordBody: { color: '#46516a', fontSize: 14, lineHeight: 21, marginTop: 8 },
  recordImage: { backgroundColor: '#f4f6fb', borderRadius: 10, height: 180, marginTop: 12, width: '100%' },
  emptyState: { color: '#68738c', paddingVertical: 30, textAlign: 'center' },
});
