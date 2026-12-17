import React from 'react';
import { apiRequest } from '../lib/api';

interface State {
  hasError: boolean;
  message: string;
}

export class ErrorBoundary extends React.Component<{ children: React.ReactNode }, State> {
  state: State = { hasError: false, message: '' };

  static getDerivedStateFromError(error: Error): State {
    return { hasError: true, message: error.message };
  }

  componentDidCatch(error: Error, info: React.ErrorInfo): void {
    apiRequest('/api/v1/telemetry/frontend-error', {
      method: 'POST',
      body: {
        error_type: 'react_boundary',
        message: error.message || 'React component crash',
        stack_trace: (error.stack ?? '') + '\n' + (info.componentStack ?? ''),
        page_url: window.location.href,
        component: 'ErrorBoundary',
      },
    }).catch(() => undefined);
  }

  render() {
    if (this.state.hasError) {
      return (
        <div className="card">
          <div className="alert alert-error">
            <strong>Application module error:</strong> {this.state.message}
          </div>
          <button
            className="btn btn-outline"
            onClick={() => this.setState({ hasError: false, message: '' })}
          >
            Retry module
          </button>
        </div>
      );
    }
    return this.props.children;
  }
}
