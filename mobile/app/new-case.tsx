import { Ionicons } from '@expo/vector-icons';
import * as ImagePicker from 'expo-image-picker';
import * as Location from 'expo-location';
import { router } from 'expo-router';
import React, { useMemo, useState } from 'react';
import { Image, KeyboardAvoidingView, Platform, Pressable, ScrollView, Switch, Text, View } from 'react-native';
import { Button, Card, Chip, Field, Screen, s } from '../src/components/ui';
import { caseStore, outbox } from '../src/lib/db';
import { useKv } from '../src/lib/hooks';
import { refreshCounts, syncNow } from '../src/lib/sync';
import type { Lookups } from '../src/lib/types';
import { colors } from '../src/theme';

const KINDS: [string, string, keyof typeof Ionicons.glyphMap, string][] = [
  ['grievance', 'Grievance', 'alert-circle', colors.rose],
  ['claim', 'Claim', 'cash', colors.amber],
  ['query', 'Query', 'help-circle', colors.sky],
  ['suggestion', 'Suggestion', 'bulb', colors.brandHi],
  ['compliment', 'Compliment', 'heart', colors.accentHi],
];
const STEPS = ['Type', 'Where', 'Details', 'Caller', 'Review'];

/** Offline-first case capture (FRQ028, FRQ034, FRQ039, FRQ040, FRQ044 validation). */
export default function NewCase() {
  const [lookups] = useKv<Lookups>('lookups');
  const [step, setStep] = useState(0);
  const [kind, setKind] = useState<string | null>(null);
  const [typeId, setTypeId] = useState<number | null>(null);
  const [programmeId, setProgrammeId] = useState<number | null>(null);
  const [districtId, setDistrictId] = useState<number | null>(null);
  const [taId, setTaId] = useState<number | null>(null);
  const [districtQ, setDistrictQ] = useState('');
  const [village, setVillage] = useState('');
  const [catchment, setCatchment] = useState('');
  const [gps, setGps] = useState<{ latitude: number; longitude: number } | null>(null);
  const [description, setDescription] = useState('');
  const [mlNumber, setMlNumber] = useState('');
  const [photos, setPhotos] = useState<string[]>([]);
  const [anonymous, setAnonymous] = useState(false);
  const [firstName, setFirstName] = useState('');
  const [lastName, setLastName] = useState('');
  const [phone, setPhone] = useState('');
  const [gender, setGender] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  const types = useMemo(() => lookups?.case_types.filter((t) => t.kind === kind) ?? [], [lookups, kind]);
  const district = lookups?.districts.find((d) => d.id === districtId);
  const programme = lookups?.programmes.find((p) => p.id === programmeId);
  const districts = useMemo(() => (lookups?.districts ?? []).filter((d) => d.name.toLowerCase().startsWith(districtQ.toLowerCase())), [lookups, districtQ]);

  const errors: string[] = [];
  if (step >= 2 && description.trim().length < 5) errors.push('Describe the issue (at least 5 characters).');
  if (step >= 3 && phone && !/^[+0-9 ()-]{7,20}$/.test(phone)) errors.push('Phone number looks invalid.');

  const tagLocation = async () => {
    const { status } = await Location.requestForegroundPermissionsAsync();
    if (status !== 'granted') return;
    const pos = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
    setGps({ latitude: +pos.coords.latitude.toFixed(6), longitude: +pos.coords.longitude.toFixed(6) });
  };

  const addPhoto = async () => {
    const perm = await ImagePicker.requestCameraPermissionsAsync();
    const res = perm.granted ? await ImagePicker.launchCameraAsync({ quality: 0.6 }) : await ImagePicker.launchImageLibraryAsync({ quality: 0.6 });
    if (!res.canceled) setPhotos((p) => [...p, res.assets[0].uri].slice(0, 5));
  };

  const save = async () => {
    setSaving(true);
    const data: Record<string, unknown> = {
      description: description.trim(),
      case_type_id: typeId,
      programme_id: programmeId,
      district_id: districtId,
      traditional_authority_id: taId,
      village: village || null,
      catchment: catchment || null,
      beneficiary_ref: mlNumber || null,
      latitude: gps?.latitude ?? null,
      longitude: gps?.longitude ?? null,
      channel: 'mobile',
      complainant: anonymous ? { is_anonymous: true, gender } : { first_name: firstName || null, last_name: lastName || null, phone: phone || null, gender },
      _attachments: photos,
    };
    const id = await outbox.add('create_case', data);
    const type = lookups?.case_types.find((t) => t.id === typeId);
    await caseStore.upsertMany([{
      id: 0, uuid: id, reference: `LOCAL-${id.slice(0, 8).toUpperCase()}`, status: 'registered', status_label: 'Not synced', priority: 'normal', channel: 'mobile',
      assigned_level: 'call_centre', subject: null, description: data.description as string, kind, case_type: type ? { id: type.id, name: type.name, kind: type.kind, is_sensitive: type.is_sensitive } : null,
      district: district ? { id: district.id, code: district.code, name: district.name } : null, village: village || null, beneficiary_ref: mlNumber || null,
      is_possible_duplicate: false, is_overdue: false, due_at: null, resolution_summary: null, created_at: new Date().toISOString(), updated_at: new Date().toISOString(), pending: true,
    }]);
    await refreshCounts();
    syncNow();
    setSaving(false);
    router.back();
  };

  const next = () => (step < STEPS.length - 1 ? setStep(step + 1) : save());
  const canNext = [!!kind, true, description.trim().length >= 5, errors.length === 0, true][step];

  return (
    <Screen edges={['top', 'bottom']}>
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1 }}>
        <View style={{ flexDirection: 'row', alignItems: 'center', padding: 20, paddingBottom: 8 }}>
          <Pressable onPress={() => (step ? setStep(step - 1) : router.back())} hitSlop={12}><Ionicons name={step ? 'chevron-back' : 'close'} size={26} color={colors.text} /></Pressable>
          <Text style={[s.h2, { flex: 1, textAlign: 'center' }]}>New case · {STEPS[step]}</Text>
          <Text style={s.muted}>{step + 1}/{STEPS.length}</Text>
        </View>
        <View style={{ flexDirection: 'row', gap: 6, paddingHorizontal: 20, marginBottom: 12 }}>
          {STEPS.map((_, i) => <View key={i} style={{ flex: 1, height: 4, borderRadius: 4, backgroundColor: i <= step ? colors.brand : colors.cardHi }} />)}
        </View>

        <ScrollView contentContainerStyle={{ padding: 20, paddingBottom: 40 }} keyboardShouldPersistTaps="handled">
          {!lookups ? <Text style={{ color: colors.amber, marginBottom: 12 }}>Reference lists not downloaded yet. Connect once and sync.</Text> : null}

          {step === 0 && (
            <>
              <Text style={[s.label, { marginBottom: 10 }]}>What kind of case?</Text>
              <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 10, marginBottom: 20 }}>
                {KINDS.map(([k, label, icon, tint]) => (
                  <Pressable key={k} onPress={() => { setKind(k); setTypeId(null); }} style={{ width: '31%', aspectRatio: 1, borderRadius: 20, borderWidth: 1.5, borderColor: kind === k ? tint : colors.border, backgroundColor: kind === k ? tint + '22' : colors.card, alignItems: 'center', justifyContent: 'center', gap: 8 }}>
                    <Ionicons name={icon} size={28} color={tint} />
                    <Text style={{ color: colors.text, fontWeight: '700', fontSize: 13 }}>{label}</Text>
                  </Pressable>
                ))}
              </View>
              {types.length ? (
                <>
                  <Text style={s.label}>Type (optional)</Text>
                  <View style={{ flexDirection: 'row', flexWrap: 'wrap', marginBottom: 16 }}>
                    {types.map((t) => <Chip key={t.id} label={t.name} active={typeId === t.id} color={t.is_sensitive ? colors.rose : undefined} onPress={() => setTypeId(typeId === t.id ? null : t.id)} />)}
                  </View>
                </>
              ) : null}
              <Text style={s.label}>Programme</Text>
              <View style={{ flexDirection: 'row', flexWrap: 'wrap' }}>
                {lookups?.programmes.map((p) => <Chip key={p.id} label={p.code} active={programmeId === p.id} onPress={() => setProgrammeId(programmeId === p.id ? null : p.id)} />)}
              </View>
            </>
          )}

          {step === 1 && (
            <>
              <Field label="District" value={district ? district.name : districtQ} onChangeText={(t) => { setDistrictQ(t); setDistrictId(null); setTaId(null); }} placeholder="Type to search" />
              {!district && districtQ ? (
                <View style={{ flexDirection: 'row', flexWrap: 'wrap', marginTop: -6, marginBottom: 10 }}>
                  {districts.slice(0, 8).map((d) => <Chip key={d.id} label={d.name} onPress={() => { setDistrictId(d.id); setDistrictQ(''); }} />)}
                </View>
              ) : null}
              {district?.traditional_authorities.length ? (
                <>
                  <Text style={s.label}>Traditional Authority</Text>
                  <View style={{ flexDirection: 'row', flexWrap: 'wrap', marginBottom: 8 }}>
                    {district.traditional_authorities.map((t) => <Chip key={t.id} label={t.name} active={taId === t.id} onPress={() => setTaId(taId === t.id ? null : t.id)} />)}
                  </View>
                </>
              ) : null}
              <Field label="Village" value={village} onChangeText={setVillage} />
              {programme?.uses_catchment ? <Field label="Catchment (public works)" value={catchment} onChangeText={setCatchment} /> : null}
              <Button title={gps ? `Location tagged (${gps.latitude}, ${gps.longitude})` : 'Tag GPS location'} icon="locate" variant="ghost" onPress={tagLocation} />
            </>
          )}

          {step === 2 && (
            <>
              <Field label="What happened?" value={description} onChangeText={setDescription} multiline placeholder="Describe the issue, where and when" />
              <Field label="ML / form number" value={mlNumber} onChangeText={setMlNumber} placeholder="Optional" autoCapitalize="characters" />
              <Text style={s.label}>Photos / evidence</Text>
              <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 10 }}>
                {photos.map((uri) => <Image key={uri} source={{ uri }} style={{ width: 72, height: 72, borderRadius: 14 }} />)}
                <Pressable onPress={addPhoto} style={{ width: 72, height: 72, borderRadius: 14, borderWidth: 1, borderStyle: 'dashed', borderColor: colors.faint, alignItems: 'center', justifyContent: 'center' }}>
                  <Ionicons name="camera" size={24} color={colors.muted} />
                </Pressable>
              </View>
            </>
          )}

          {step === 3 && (
            <>
              <Card style={{ flexDirection: 'row', alignItems: 'center', marginBottom: 16 }}>
                <Text style={{ color: colors.text, flex: 1 }}>Caller wishes to stay anonymous</Text>
                <Switch value={anonymous} onValueChange={setAnonymous} trackColor={{ true: colors.brand }} />
              </Card>
              {!anonymous && (
                <>
                  <Field label="First name" value={firstName} onChangeText={setFirstName} />
                  <Field label="Surname" value={lastName} onChangeText={setLastName} />
                  <Field label="Phone" value={phone} onChangeText={setPhone} keyboardType="phone-pad" placeholder="0999 123 456" />
                </>
              )}
              <Text style={s.label}>Gender</Text>
              <View style={{ flexDirection: 'row' }}>
                {['female', 'male', 'other'].map((g) => <Chip key={g} label={g[0].toUpperCase() + g.slice(1)} active={gender === g} onPress={() => setGender(gender === g ? null : g)} />)}
              </View>
              <Text style={[s.muted, { marginTop: 8 }]}>All caller details are optional and stored encrypted.</Text>
            </>
          )}

          {step === 4 && (
            <Card>
              {[
                ['Kind', KINDS.find((k) => k[0] === kind)?.[1]],
                ['Type', lookups?.case_types.find((t) => t.id === typeId)?.name ?? 'Classify later'],
                ['Programme', programme?.name ?? '–'],
                ['District', district?.name ?? '–'],
                ['Village', village || '–'],
                ['ML / form no.', mlNumber || '–'],
                ['Caller', anonymous ? 'Anonymous' : [firstName, lastName].filter(Boolean).join(' ') || 'Not provided'],
                ['GPS', gps ? 'Tagged' : '–'],
                ['Photos', String(photos.length)],
              ].map(([k, v]) => (
                <View key={k} style={{ flexDirection: 'row', paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: colors.border }}>
                  <Text style={[s.muted, { width: 120 }]}>{k}</Text>
                  <Text style={{ color: colors.text, flex: 1, fontWeight: '600' }}>{v}</Text>
                </View>
              ))}
              <Text style={{ color: colors.text, marginTop: 12 }}>{description}</Text>
            </Card>
          )}

          {errors.map((e) => <Text key={e} style={{ color: colors.rose, marginTop: 8 }}>{e}</Text>)}
        </ScrollView>
        <View style={{ padding: 20, paddingTop: 0 }}>
          <Button title={step === STEPS.length - 1 ? 'Save case' : 'Continue'} icon={step === STEPS.length - 1 ? 'checkmark' : 'arrow-forward'} onPress={next} disabled={!canNext} loading={saving} />
          {step === STEPS.length - 1 ? <Text style={[s.muted, { textAlign: 'center', marginTop: 8, fontSize: 12 }]}>Saved on this phone and uploaded automatically when online.</Text> : null}
        </View>
      </KeyboardAvoidingView>
    </Screen>
  );
}
