<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import FamilyController from '@/actions/App/Http/Controllers/Settings/FamilyController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDay } from '@/lib/money';
import { deviceTimezone, timezoneLabel } from '@/lib/timezone';

const props = defineProps<{
    family: {
        id: number;
        name: string;
        timezone: string;
    };
    timezones: string[];
}>();

const page = usePage();

const timezone = ref(props.family.timezone);

/** Offered as a shortcut when this device is somewhere else. */
const thisDevice = deviceTimezone();
</script>

<template>
    <Head title="Family settings" />

    <h1 class="sr-only">Family settings</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Family"
            description="Your family's name, and the timezone that decides when a day and a month start"
        />

        <Form
            v-bind="FamilyController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    :default-value="family.name"
                    required
                    placeholder="Our family"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="timezone">Timezone</Label>
                <select
                    id="timezone"
                    v-model="timezone"
                    name="timezone"
                    class="mt-1 h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30"
                    :aria-invalid="errors.timezone !== undefined"
                >
                    <option v-for="zone in timezones" :key="zone" :value="zone">
                        {{ timezoneLabel(zone) }}
                    </option>
                </select>
                <p class="text-sm text-muted-foreground">
                    <template v-if="page.props.today">
                        It's {{ formatDay(page.props.today) }} there.
                    </template>
                    <template
                        v-if="
                            thisDevice !== timezone &&
                            timezones.includes(thisDevice)
                        "
                    >
                        This device is in
                        {{ timezoneLabel(thisDevice) }}.
                        <button
                            type="button"
                            class="rounded-sm font-medium text-foreground underline underline-offset-4 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            @click="timezone = thisDevice"
                        >
                            Use it
                        </button>
                    </template>
                </p>
                <InputError class="mt-2" :message="errors.timezone" />
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing" data-test="update-family-button"
                    >Save</Button
                >
            </div>
        </Form>
    </div>
</template>
