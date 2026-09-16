import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  transpilePackages: ['@icams/shared'],
  async rewrites() {
    return [
      {
        source: '/api/v1/:path*',
        destination: 'http://127.0.0.1:8000/api/v1/:path*',
      },
      {
        source: '/sanctum/:path*',
        destination: 'http://127.0.0.1:8000/sanctum/:path*',
      },
    ];
  },
};

export default nextConfig;
