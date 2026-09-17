import { redirect } from 'next/navigation';

export default function ComplaintsIndexPage() {
  redirect('/complaints/new');
}
