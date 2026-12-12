
<script setup lang="ts">
import { ref } from "vue";
import BaseSkeleton from "~/components/BaseSkeleton.vue";
import RevenueWidget from "~/components/RevenueWidget.vue";
import PolicyWidget from "~/components/PolicyWidget.vue";
import QuoteWidget from "~/components/QuoteWidget.vue";

const loading = ref(false);
const revenue = ref(0);
const policies = ref(0);
const quotes = ref(0);

definePageMeta({ middleware: ["auth"] });
</script>

<template>
    <main>
        <h1>Dashboard</h1>

        <BaseSkeleton v-if="loading" />

        <section v-else>
            <RevenueWidget :value="revenue" />
            <PolicyWidget :value="policies" />
            <QuoteWidget :value="quotes" />
        </section>
    </main>
</template>
