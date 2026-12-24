package main

import (
	"context"
	"fmt"
	"net"
	"net/netip"
	"strings"
)

var blockedPrefixes = []netip.Prefix{
	netip.MustParsePrefix("100.64.0.0/10"),
	netip.MustParsePrefix("192.0.0.0/24"),
	netip.MustParsePrefix("192.0.2.0/24"),
	netip.MustParsePrefix("198.18.0.0/15"),
	netip.MustParsePrefix("198.51.100.0/24"),
	netip.MustParsePrefix("203.0.113.0/24"),
	netip.MustParsePrefix("240.0.0.0/4"),
	netip.MustParsePrefix("2001:db8::/32"),
	netip.MustParsePrefix("2001::/23"),
	netip.MustParsePrefix("0.0.0.0/8"),
	netip.MustParsePrefix("192.88.99.0/24"),
	netip.MustParsePrefix("64:ff9b:1::/48"),
	netip.MustParsePrefix("100::/64"),
	netip.MustParsePrefix("2002::/16"),
	netip.MustParsePrefix("3fff::/20"),
}

func isPublicIP(ip netip.Addr) bool {
	ip = ip.Unmap()

	if !ip.IsValid() ||
		!ip.IsGlobalUnicast() ||
		ip.IsPrivate() ||
		ip.IsLoopback() ||
		ip.IsLinkLocalUnicast() ||
		ip.IsLinkLocalMulticast() ||
		ip.IsMulticast() ||
		ip.IsUnspecified() {
		return false
	}

	for _, prefix := range blockedPrefixes {
		if prefix.Contains(ip) {
			return false
		}
	}

	return true
}

func dialPublicContext(ctx context.Context, network, address string) (net.Conn, error) {
	host, port, err := net.SplitHostPort(address)
	if err != nil {
		return nil, fmt.Errorf("invalid target address")
	}

	host = strings.TrimSuffix(host, ".")
	if host == "" {
		return nil, fmt.Errorf("empty target host")
	}

	var ips []netip.Addr

	if ip, err := netip.ParseAddr(host); err == nil {
		ips = []netip.Addr{ip}
	} else {
		ips, err = net.DefaultResolver.LookupNetIP(ctx, "ip", host)
		if err != nil {
			return nil, fmt.Errorf("cannot resolve target host")
		}
	}

	if len(ips) == 0 {
		return nil, fmt.Errorf("target host has no IP address")
	}

	// Tolak seluruh host jika salah satu hasil DNS mengarah ke IP nonpublik.
	for _, ip := range ips {
		if !isPublicIP(ip) {
			return nil, fmt.Errorf("target resolves to a non-public IP address")
		}
	}

	dialer := &net.Dialer{}
	var lastErr error

	for _, ip := range ips {
		conn, err := dialer.DialContext(
			ctx,
			network,
			net.JoinHostPort(ip.String(), port),
		)
		if err == nil {
			return conn, nil
		}
		lastErr = err
	}

	return nil, lastErr
}
