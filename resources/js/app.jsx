import React from 'react';
import { createRoot } from 'react-dom/client';
import {
    Pressable,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    View,
} from 'react-native';

const root = document.getElementById('react-native-app');

if (root) {
    const loginUrl = root.dataset.loginUrl;
    const registerUrl = root.dataset.registerUrl;

    function App() {
        return (
            <SafeAreaView style={styles.page}>
                <ScrollView contentContainerStyle={styles.scroll}>
                    <View style={styles.shell}>
                        <View style={styles.header}>
                            <View style={styles.brand}>
                                <View style={styles.logo}>
                                    <Text style={styles.logoText}>LR</Text>
                                </View>
                                <Text style={styles.brandName}>Laravel Relationships</Text>
                            </View>

                            <View style={styles.nav}>
                                <Pressable
                                    accessibilityRole="link"
                                    onPress={() => { window.location.assign(loginUrl); }}
                                    style={({ hovered, pressed }) =>
                                        [styles.navButton, (hovered || pressed) && styles.navButtonPressed]}
                                >
                                    <Text style={styles.navButtonText}>Log in</Text>
                                </Pressable>
                                <Pressable
                                    accessibilityRole="link"
                                    onPress={() => { window.location.assign(registerUrl); }}
                                    style={({ hovered, pressed }) =>
                                        [styles.primaryNavButton, (hovered || pressed) && styles.primaryNavButtonPressed]}
                                >
                                    <Text style={styles.primaryNavButtonText}>Get started</Text>
                                </Pressable>
                            </View>
                        </View>

                        <View style={styles.hero}>
                            <View style={styles.heroCopy}>
                                <View style={styles.eyebrow}>
                                    <View style={styles.eyebrowDot} />
                                    <Text style={styles.eyebrowText}>Laravel relationships made clear</Text>
                                </View>
                                <Text style={styles.title}>
                                    Learn how your data
                                    <Text style={styles.titleAccent}> connects.</Text>
                                </Text>
                                <Text style={styles.subtitle}>
                                    Explore users, posts, and roles through practical examples of
                                    one-to-many and many-to-many relationships.
                                </Text>

                                <View style={styles.actions}>
                                    <Pressable
                                        accessibilityRole="link"
                                        onPress={() => { window.location.assign(registerUrl); }}
                                        style={({ hovered, pressed }) =>
                                            [styles.primaryButton, (hovered || pressed) && styles.primaryButtonPressed]}
                                    >
                                        <Text style={styles.primaryButtonText}>Create an account</Text>
                                    </Pressable>
                                    <Pressable
                                        accessibilityRole="link"
                                        onPress={() => { window.location.assign(loginUrl); }}
                                        style={({ hovered, pressed }) =>
                                            [styles.secondaryButton, (hovered || pressed) && styles.secondaryButtonPressed]}
                                    >
                                        <Text style={styles.secondaryButtonText}>View existing account</Text>
                                    </Pressable>
                                </View>
                            </View>

                            <View style={styles.visual}>
                                <View style={styles.card}>
                                    <View style={styles.cardTop}>
                                        <View>
                                            <Text style={styles.cardLabel}>Relationship map</Text>
                                            <Text style={styles.cardHeading}>Your application</Text>
                                        </View>
                                        <View style={styles.status}>
                                            <View style={styles.statusDot} />
                                            <Text style={styles.statusText}>Live</Text>
                                        </View>
                                    </View>

                                    <View style={styles.graph}>
                                        <View style={styles.nodeColumn}>
                                            <View style={[styles.node, styles.nodeUser]}>
                                                <Text style={styles.nodeTitle}>User</Text>
                                                <Text style={styles.nodeMeta}>1 user</Text>
                                            </View>
                                        </View>

                                        <View style={styles.connectorColumn}>
                                            <View style={styles.line} />
                                            <Text style={styles.relationText}>has many</Text>
                                            <View style={styles.line} />
                                        </View>

                                        <View style={styles.nodeColumn}>
                                            <View style={[styles.node, styles.nodePost]}>
                                                <Text style={styles.nodeTitle}>Posts</Text>
                                                <Text style={styles.nodeMeta}>many posts</Text>
                                            </View>
                                            <View style={[styles.node, styles.nodeRole]}>
                                                <Text style={styles.nodeTitle}>Roles</Text>
                                                <Text style={styles.nodeMeta}>many roles</Text>
                                            </View>
                                        </View>
                                    </View>
                                </View>
                            </View>
                        </View>
                    </View>
                </ScrollView>
            </SafeAreaView>
        );
    }

    createRoot(root).render(
        <React.StrictMode>
            <App />
        </React.StrictMode>,
    );
}

const styles = StyleSheet.create({
    page: {
        minHeight: '100vh',
        backgroundColor: '#f7f8fc',
    },
    scroll: {
        minHeight: '100vh',
    },
    shell: {
        width: '100%',
        maxWidth: 1180,
        alignSelf: 'center',
        paddingHorizontal: 32,
        paddingVertical: 24,
    },
    header: {
        flexDirection: 'row',
        alignItems: 'center',
        justifyContent: 'space-between',
        marginBottom: 64,
    },
    brand: {
        flexDirection: 'row',
        alignItems: 'center',
        gap: 10,
    },
    logo: {
        width: 42,
        height: 42,
        borderRadius: 12,
        backgroundColor: '#635bff',
        alignItems: 'center',
        justifyContent: 'center',
    },
    logoText: {
        color: '#ffffff',
        fontSize: 15,
        fontWeight: '800',
    },
    brandName: {
        color: '#17182a',
        fontSize: 17,
        fontWeight: '800',
    },
    nav: {
        flexDirection: 'row',
        alignItems: 'center',
        gap: 10,
    },
    navButton: {
        paddingHorizontal: 18,
        paddingVertical: 12,
        borderRadius: 10,
    },
    navButtonPressed: {
        backgroundColor: '#eceef7',
    },
    navButtonText: {
        color: '#30324a',
        fontSize: 15,
        fontWeight: '700',
    },
    primaryNavButton: {
        backgroundColor: '#635bff',
        borderRadius: 10,
        paddingHorizontal: 18,
        paddingVertical: 12,
    },
    primaryNavButtonPressed: {
        backgroundColor: '#4f46d9',
    },
    primaryNavButtonText: {
        color: '#ffffff',
        fontSize: 15,
        fontWeight: '800',
    },
    hero: {
        flexDirection: 'row',
        alignItems: 'center',
        justifyContent: 'space-between',
        gap: 48,
        minHeight: 560,
    },
    heroCopy: {
        flex: 1,
        maxWidth: 590,
    },
    eyebrow: {
        alignSelf: 'flex-start',
        flexDirection: 'row',
        alignItems: 'center',
        gap: 8,
        backgroundColor: '#eeefff',
        borderRadius: 999,
        paddingHorizontal: 14,
        paddingVertical: 8,
        marginBottom: 20,
    },
    eyebrowDot: {
        width: 8,
        height: 8,
        borderRadius: 4,
        backgroundColor: '#635bff',
    },
    eyebrowText: {
        color: '#514ac5',
        fontSize: 13,
        fontWeight: '800',
    },
    title: {
        color: '#17182a',
        fontSize: 68,
        lineHeight: 74,
        fontWeight: '900',
        letterSpacing: -2,
        marginBottom: 22,
    },
    titleAccent: {
        color: '#635bff',
    },
    subtitle: {
        color: '#696b7d',
        fontSize: 19,
        lineHeight: 30,
        maxWidth: 540,
        marginBottom: 32,
    },
    actions: {
        flexDirection: 'row',
        flexWrap: 'wrap',
        gap: 12,
    },
    primaryButton: {
        backgroundColor: '#635bff',
        borderRadius: 12,
        paddingHorizontal: 22,
        paddingVertical: 16,
    },
    primaryButtonPressed: {
        backgroundColor: '#4f46d9',
    },
    primaryButtonText: {
        color: '#ffffff',
        fontSize: 16,
        fontWeight: '800',
    },
    secondaryButton: {
        backgroundColor: '#ffffff',
        borderWidth: 1,
        borderColor: '#dddfea',
        borderRadius: 12,
        paddingHorizontal: 22,
        paddingVertical: 16,
    },
    secondaryButtonPressed: {
        backgroundColor: '#f1f2f7',
    },
    secondaryButtonText: {
        color: '#30324a',
        fontSize: 16,
        fontWeight: '800',
    },
    visual: {
        flex: 1,
        maxWidth: 480,
        minWidth: 360,
    },
    card: {
        backgroundColor: '#ffffff',
        borderRadius: 24,
        borderWidth: 1,
        borderColor: '#e8e9f1',
        padding: 24,
        boxShadow: '0 24px 60px rgba(49, 46, 129, 0.12)',
    },
    cardTop: {
        flexDirection: 'row',
        alignItems: 'flex-start',
        justifyContent: 'space-between',
        marginBottom: 28,
    },
    cardLabel: {
        color: '#8a8c9e',
        fontSize: 12,
        fontWeight: '700',
        marginBottom: 5,
    },
    cardHeading: {
        color: '#17182a',
        fontSize: 20,
        fontWeight: '900',
    },
    status: {
        flexDirection: 'row',
        alignItems: 'center',
        gap: 6,
        backgroundColor: '#eaf9f1',
        borderRadius: 999,
        paddingHorizontal: 10,
        paddingVertical: 7,
    },
    statusDot: {
        width: 7,
        height: 7,
        borderRadius: 4,
        backgroundColor: '#36b878',
    },
    statusText: {
        color: '#277b55',
        fontSize: 12,
        fontWeight: '800',
    },
    graph: {
        minHeight: 300,
        flexDirection: 'row',
        alignItems: 'center',
        justifyContent: 'center',
    },
    nodeColumn: {
        gap: 18,
        alignItems: 'center',
    },
    connectorColumn: {
        width: 110,
        alignItems: 'center',
    },
    line: {
        height: 1,
        width: 110,
        backgroundColor: '#d7d9e6',
    },
    relationText: {
        color: '#777991',
        fontSize: 11,
        fontWeight: '800',
        backgroundColor: '#ffffff',
        paddingHorizontal: 8,
        paddingVertical: 5,
    },
    node: {
        width: 148,
        minHeight: 86,
        borderRadius: 16,
        justifyContent: 'center',
        paddingHorizontal: 16,
    },
    nodeUser: {
        backgroundColor: '#eeefff',
        borderWidth: 1,
        borderColor: '#dcdcff',
    },
    nodePost: {
        backgroundColor: '#eef8ff',
        borderWidth: 1,
        borderColor: '#d9edf9',
    },
    nodeRole: {
        backgroundColor: '#fff3e8',
        borderWidth: 1,
        borderColor: '#f7dfc9',
    },
    nodeTitle: {
        color: '#17182a',
        fontSize: 16,
        fontWeight: '900',
        marginBottom: 5,
    },
    nodeMeta: {
        color: '#777991',
        fontSize: 12,
        fontWeight: '600',
    },
});
